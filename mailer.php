<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/store.php';
require __DIR__.'/lib/Exception.php';
require __DIR__.'/lib/SMTP.php';
require __DIR__.'/lib/PHPMailer.php';

function sendLetter(array $cfg, string $title, string $body): void {
    $m = new PHPMailer(true);
    $m->isSMTP();
    $m->CharSet = 'UTF-8';
    $m->Host = $cfg['host'];
    $m->Port = (int)$cfg['port'];
    $m->SMTPAuth = true;
    $m->SMTPSecure = $cfg['tls'];
    $m->Username = $cfg['user'];
    $m->Password = $cfg['password'];
    $m->Timeout = 10;
    $m->setFrom($cfg['from'],'ТольяттиОптикСтрой');
    $m->addAddress($cfg['recipient']);
    $m->Subject = $title;
    $m->Body = $body;
    $m->send();
}

if (!is_file(__DIR__.'/config.php')) exit("Нет config.php. Демо-режим.\n");
$cfg = settings();
if (($argv[1] ?? '') === '--test') {
    sendLetter($cfg, 'Проверка почты сайта', 'Проверочное письмо без данных абонента.');
    exit("SMTP-сервер принял тестовое письмо.\n");
}
if (!$cfg['live']) exit("Демо-режим.\n");
$db = db();
$lock = fopen(__DIR__.'/private/mailer.lock','c');
if (!flock($lock, LOCK_EX|LOCK_NB)) exit;
$now = time();
$db->prepare('DELETE FROM requests WHERE created <= ?')->execute([$now-30*86400]);
$db->prepare('DELETE FROM limits_ip WHERE created < ?')->execute([$now-600]);
$stmt = $db->prepare('SELECT * FROM requests WHERE sent IS NULL AND next_try<=? ORDER BY id LIMIT 20');
$stmt->execute([$now]);
$failed = false;
date_default_timezone_set('Europe/Samara');
foreach ($stmt->fetchAll() as $row) {
    $id = $row['id'];
    $body = "Дата (Тольятти): ".date('d.m.Y H:i',$row['created'])."\n".
            "Телефон: ".$row['phone']."\nАдрес: ".$row['address']."\nТариф: ".$row['plan']."\n".
            "Согласие на обработку данных получено.";
    try {
        sendLetter($cfg,"Заявка №$id на подключение",$body);
        $db->prepare('UPDATE requests SET sent=? WHERE id=?')->execute([time(),$id]);
    } catch (Throwable $e) {
        $failed = true;
        $delay = min(3600,60*2**min((int)$row['attempts'],6));
        $db->prepare('UPDATE requests SET attempts=attempts+1,next_try=? WHERE id=?')->execute([time()+$delay,$id]);
        fwrite(STDERR,"Заявка №$id не доставлена. Повтор через $delay сек. Проверьте SMTP.\n");
    }
}
exit($failed ? 1 : 0);
