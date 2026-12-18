<?php
declare(strict_types=1);

// Small installations only. Each change commits the whole queue in one rename.
final class JsonRequests implements RequestStore {
    private const FILE = REQUEST_DIR.'/requests.json';

    private function read(): array {
        clearstatcache(true, self::FILE);
        if (!file_exists(self::FILE)) return ['last_id'=>0, 'requests'=>[], 'limits_ip'=>[]];
        $contents = file_get_contents(self::FILE);
        if ($contents === false) throw new RuntimeException('Не удалось прочитать заявки.');
        $state = json_decode($contents, true, 32, JSON_THROW_ON_ERROR);
        if (!is_int($state['last_id'] ?? null) || $state['last_id'] < 0 ||
            !is_array($state['requests'] ?? null) || !is_array($state['limits_ip'] ?? null)) {
            throw new RuntimeException('Неверный формат requests.json.');
        }
        foreach ($state['requests'] as $id=>$row) {
            if (($row['id'] ?? null) !== $id || $id < 1 || $id > $state['last_id'] ||
                !isset($row['phone'], $row['address'], $row['plan'], $row['created'], $row['attempts'], $row['next_try']) ||
                !array_key_exists('sent', $row) || !array_key_exists('max', $row)) {
                throw new RuntimeException('Ошибка записи в requests.json.');
            }
        }
        return $state;
    }

    private function write(array $state): void {
        $json = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE |
                            JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";
        $tmp = self::FILE.'.tmp';
        $out = fopen($tmp, 'wb');
        if (!$out) throw new RuntimeException('Не удалось открыть временный файл.');
        try {
            if (fwrite($out, $json) !== strlen($json) || !fflush($out) ||
                (function_exists('fsync') && !fsync($out))) {
                throw new RuntimeException('Не удалось полностью записать заявки.');
            }
            fclose($out);
            if (!rename($tmp, self::FILE)) throw new RuntimeException('Не удалось сохранить заявки.');
        } finally {
            if (is_resource($out)) fclose($out);
            if (is_file($tmp)) unlink($tmp);
        }
    }

    // A separate lock survives replacement of the data file. No network I/O under this lock.
    private function transaction(callable $operation): mixed {
        $lock = fopen(REQUEST_DIR.'/requests.lock', 'c');
        if (!$lock) throw new RuntimeException('Не удалось открыть файл блокировки.');
        try {
            if (!flock($lock, LOCK_EX)) throw new RuntimeException('Нет блокировки заявок.');
            $state = $this->read();
            $before = $state;
            $result = $operation($state);
            if ($before !== $state || !file_exists(self::FILE)) $this->write($state);
            return $result;
        } finally {
            fclose($lock);
        }
    }

    private static function trimLimits(array &$state, int $now): void {
        $state['limits_ip'] = array_values(array_filter($state['limits_ip'],
            static fn($entry) => $entry['created'] >= $now - 600));
    }

    public function save(array $request, string $ipToken, bool $notify): int {
        return $this->transaction(static function (array &$state) use ($request, $ipToken, $notify) {
            $now = $request['created'];
            self::trimLimits($state, $now);
            $phoneCount = 0;
            foreach ($state['requests'] as $row) {
                if ($row['created'] < $now - 600 || $row['phone'] !== $request['phone']) continue;
                if ($row['created'] >= $now - 120 && $row['address'] === $request['address']
                    && $row['plan'] === $request['plan']) return $row['id'];
                ++$phoneCount;
            }
            $ipCount = 0;
            foreach ($state['limits_ip'] as $entry) if ($entry['token'] === $ipToken) ++$ipCount;
            if ($phoneCount >= 3 || $ipCount >= 10) return 0;
            $state['limits_ip'][] = ['token'=>$ipToken, 'created'=>$now];
            $id = ++$state['last_id'];
            $state['requests'][$id] = ['id'=>$id] + $request + [
                'attempts'=>0, 'next_try'=>0, 'sent'=>null,
                'max'=>$notify ? ['attempts'=>0,'next_try'=>0] : null,
            ];
            return $id;
        });
    }

    public function pending(string $channel, int $now): array {
        return $this->transaction(static function (array &$state) use ($channel, $now) {
            if ($channel === 'mail') self::trimLimits($state, $now);
            $out = [];
            foreach ($state['requests'] as $id=>$row) {
                if ($row['created'] <= $now - RETENTION) {
                    if ($channel === 'mail') unset($state['requests'][$id]);
                    continue;
                }
                if (count($out) >= 20) continue;
                if ($channel === 'mail') {
                    if ($row['sent'] === null && $row['next_try'] <= $now) $out[] = $row;
                } elseif ($row['max'] !== null && $row['max']['next_try'] <= $now) {
                    $out[] = ['id'=>$id, 'attempts'=>$row['max']['attempts']];
                }
            }
            return $out;
        });
    }

    public function finish(string $channel, array $batch, bool $success): void {
        $this->transaction(static function (array &$state) use ($channel, $batch, $success) {
            foreach ($batch as $item) {
                $id = $item['id'];
                if (!isset($state['requests'][$id])) continue;
                $row = &$state['requests'][$id];
                if ($success) {
                    if ($channel === 'mail') $row['sent'] = time();
                    else $row['max'] = null;
                } else {
                    if ($channel === 'mail') $queue = &$row;
                    else $queue = &$row['max'];
                    $queue['next_try'] = time() + retryDelay($queue['attempts']);
                    ++$queue['attempts'];
                    unset($queue);
                }
                unset($row);
            }
        });
    }

    public function stats(): array {
        return $this->transaction(static function (array $state) {
            $stats = array_fill_keys(['Почта','MAX'], ['total'=>0,'retries'=>0]);
            foreach ($state['requests'] as $row) {
                if ($row['sent'] === null) {
                    ++$stats['Почта']['total'];
                    if ($row['attempts']) ++$stats['Почта']['retries'];
                }
                if ($row['max'] !== null) {
                    ++$stats['MAX']['total'];
                    if ($row['max']['attempts']) ++$stats['MAX']['retries'];
                }
            }
            return $stats;
        });
    }
}
