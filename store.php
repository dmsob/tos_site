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

function db(): PDO {
    umask(0077);
    $dir = __DIR__.'/private';
    if (!is_dir($dir) && !mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('Не создан закрытый каталог заявок');
    }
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
    return $db;
}

function saveRequest(string $phone, string $address, string $plan, string $client, ?array $tariff, string $consentFile): int {
    $cfg = settings();
    $db = db();
    $time = time();
    $token = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $cfg['password']);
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
            $hash = hash_file('sha256', $consentFile);
            if (!$hash) throw new RuntimeException('Нет документа согласия');
            $q = $db->prepare('INSERT INTO requests(created,phone,address,plan,consent_hash) VALUES (?,?,?,?,?)');
            $q->execute([$time,$phone,$address,$plan,$hash]);
            $id = $db->lastInsertId();
            $db->prepare('INSERT INTO request_details(id,client,tariff,speed,price) VALUES (?,?,?,?,?)')
               ->execute([$id,$client,$tariff['name'] ?? $plan,$tariff['speed'] ?? null,$tariff['price'] ?? null]);
            if (($cfg['max_enabled'] ?? false) === true) {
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
