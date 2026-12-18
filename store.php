<?php
declare(strict_types=1);

function settings(): array {
    $config = require __DIR__.'/config.php';
    if (!filter_var($config['recipient'], FILTER_VALIDATE_EMAIL) ||
        !filter_var($config['from'], FILTER_VALIDATE_EMAIL) ||
        !$config['user'] || !$config['password'] || !$config['host'] ||
        !in_array($config['tls'], ['ssl','tls'], true) || (int)$config['port'] < 1 || (int)$config['port'] > 65535) {
        throw new RuntimeException('Заполните настройки SMTP в config.php');
    }
    return $config;
}

const REQUEST_DIR = __DIR__.'/private';
const RETENTION = 30 * 86400;

interface RequestStore {
    public function save(array $request, string $ipToken, bool $notify): int;
    public function pending(string $channel, int $now): array;
    public function finish(string $channel, array $batch, bool $success): void;
    public function stats(): array;
}

function requests(): RequestStore {
    umask(0077);
    if (!is_dir(REQUEST_DIR) && !@mkdir(REQUEST_DIR, 0700) && !is_dir(REQUEST_DIR)) {
        throw new RuntimeException('Не создан закрытый каталог заявок');
    }
    if (!is_readable(REQUEST_DIR) || !is_writable(REQUEST_DIR)) {
        throw new RuntimeException('Нет доступа к каталогу private');
    }
    // Never strand requests in a second queue on an existing installation.
    if (file_exists(REQUEST_DIR.'/requests.sqlite')) {
        if (file_exists(REQUEST_DIR.'/requests.json')) {
            throw new RuntimeException('В private обнаружены два хранилища. Проверьте резервные копии.');
        }
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('Для существующей базы requests.sqlite нужен pdo_sqlite.');
        }
        require_once __DIR__.'/sqlite-store.php';
        return new SqliteRequests();
    }
    require_once __DIR__.'/json-store.php';
    return new JsonRequests();
}

function retryDelay(int $attempts): int {
    return min(3600, 60 * 2 ** min($attempts, 6));
}

function saveRequest(string $phone, string $address, string $plan, string $client, ?array $tariff, string $consentFile): int {
    $cfg = settings();
    $token = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $cfg['password']);
    $hash = hash_file('sha256', $consentFile);
    if (!$hash) throw new RuntimeException('Нет документа согласия');
    return requests()->save([
        'created'=>time(), 'phone'=>$phone, 'address'=>$address, 'plan'=>$plan,
        'client'=>$client, 'tariff'=>$tariff['name'] ?? $plan,
        'speed'=>$tariff['speed'] ?? null, 'price'=>$tariff['price'] ?? null,
        'consent_hash'=>$hash,
    ], $token, ($cfg['max_enabled'] ?? false) === true);
}
