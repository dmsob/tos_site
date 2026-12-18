<?php
declare(strict_types=1);

// Compatibility for installations that already have private/requests.sqlite.
final class SqliteRequests implements RequestStore {
    private PDO $db;

    public function __construct() {
        $dir = REQUEST_DIR;
        $db = new PDO('sqlite:'.$dir.'/requests.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5
        ]);
        $db->exec('PRAGMA busy_timeout=5000');
        $db->exec('PRAGMA secure_delete=ON');
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec('CREATE TABLE IF NOT EXISTS requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            created INTEGER NOT NULL, phone TEXT NOT NULL, address TEXT NOT NULL,
            plan TEXT NOT NULL, consent_hash TEXT NOT NULL,
            attempts INTEGER DEFAULT 0, next_try INTEGER DEFAULT 0, sent INTEGER
        )');
        // Keep tariff values at submission time, including after a price change.
        $db->exec('CREATE TABLE IF NOT EXISTS request_details (
            id INTEGER PRIMARY KEY REFERENCES requests(id) ON DELETE CASCADE,
            client TEXT NOT NULL, tariff TEXT NOT NULL, speed INTEGER, price INTEGER
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS max_queue (
            id INTEGER PRIMARY KEY REFERENCES requests(id) ON DELETE CASCADE,
            attempts INTEGER DEFAULT 0, next_try INTEGER DEFAULT 0
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS limits_ip (token TEXT, created INTEGER)');
        $db->exec('CREATE INDEX IF NOT EXISTS by_phone ON requests(phone, created)');
        $this->db = $db;
    }

    public function save(array $request, string $token, bool $notify): int {
        $db = $this->db;
        $time = $request['created'];
        $phone = $request['phone'];
        $address = $request['address'];
        $plan = $request['plan'];
        $hash = $request['consent_hash'];
        $db->exec('BEGIN IMMEDIATE');
        try {
            $db->prepare('DELETE FROM limits_ip WHERE created < ?')->execute([$time-600]);
            $q = $db->prepare('SELECT id FROM requests WHERE created>=? AND phone=? AND address=? AND plan=? LIMIT 1');
            $q->execute([$time-120,$phone,$address,$plan]);
            $id = $q->fetchColumn();
            if (!$id) {
                $byIp = $db->prepare('SELECT count(*) FROM limits_ip WHERE token=?');
                $byIp->execute([$token]);
                $byPhone = $db->prepare('SELECT count(*) FROM requests WHERE phone=? AND created>=?');
                $byPhone->execute([$phone,$time-600]);
                if ($byIp->fetchColumn() >= 10 || $byPhone->fetchColumn() >= 3) {
                    $db->exec('ROLLBACK');
                    return 0;
                }
                $db->prepare('INSERT INTO limits_ip VALUES (?,?)')->execute([$token,$time]);
                $q = $db->prepare('INSERT INTO requests(created,phone,address,plan,consent_hash) VALUES (?,?,?,?,?)');
                $q->execute([$time,$phone,$address,$plan,$hash]);
                $id = $db->lastInsertId();
                $db->prepare('INSERT INTO request_details(id,client,tariff,speed,price) VALUES (?,?,?,?,?)')
                   ->execute([$id,$request['client'],$request['tariff'],$request['speed'],$request['price']]);
                if ($notify) {
                    $db->prepare('INSERT INTO max_queue(id) VALUES (?)')->execute([$id]);
                }
            }
            $db->exec('COMMIT');
            return (int)$id;
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function pending(string $channel, int $now): array {
        $db = $this->db;
        if ($channel === 'mail') {
            $db->prepare('DELETE FROM requests WHERE created <= ?')->execute([$now-RETENTION]);
            $db->prepare('DELETE FROM limits_ip WHERE created < ?')->execute([$now-600]);
            $stmt = $db->prepare('SELECT r.*, d.client, d.tariff, d.speed, d.price
                FROM requests r LEFT JOIN request_details d ON d.id=r.id
                WHERE r.sent IS NULL AND r.next_try<=? ORDER BY r.id LIMIT 20');
            $stmt->execute([$now]);
        } else {
            $stmt = $db->prepare('SELECT q.id, q.attempts FROM max_queue q JOIN requests r ON r.id=q.id
                                  WHERE q.next_try<=? AND r.created>? ORDER BY q.id LIMIT 20');
            $stmt->execute([$now,$now-RETENTION]);
        }
        return $stmt->fetchAll();
    }

    public function finish(string $channel, array $batch, bool $success): void {
        $db = $this->db;
        $table = $channel === 'mail' ? 'requests' : 'max_queue';
        $db->beginTransaction();
        try {
            foreach ($batch as $row) {
                if (!$success) {
                    $db->prepare("UPDATE $table SET attempts=attempts+1, next_try=? WHERE id=?")
                       ->execute([time()+retryDelay($row['attempts']), $row['id']]);
                } elseif ($channel === 'mail') {
                    $db->prepare('UPDATE requests SET sent=? WHERE id=?')->execute([time(), $row['id']]);
                } else {
                    $db->prepare('DELETE FROM max_queue WHERE id=?')->execute([$row['id']]);
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function stats(): array {
        $db = $this->db;
        $db->exec('BEGIN IMMEDIATE');
        $db->exec('ROLLBACK');
        $result = [];
        foreach (['Почта'=>'requests WHERE sent IS NULL','MAX'=>'max_queue'] as $name=>$source) {
            $result[$name] = $db->query("SELECT COUNT(*) AS total, COUNT(CASE WHEN attempts>0 THEN 1 END) AS retries FROM $source")->fetch();
        }
        return $result;
    }
}
