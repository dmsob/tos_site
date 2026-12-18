<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/store.php';
require __DIR__.'/billing.php';
require __DIR__.'/lib/Exception.php';
require __DIR__.'/lib/SMTP.php';
require __DIR__.'/lib/PHPMailer.php';

function sendLetter(array $cfg, string $title, string $body, ?array $request = null): void {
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
    if ($request !== null) {
        $m->addStringAttachment(requestCsv($request),'tos-'.$request['id'].'.csv','base64','text/csv');
    }
    $m->send();
}

$mode = $argv[1] ?? '';
if (!in_array($mode, ['', '--test'], true)) {
    fwrite(STDERR,"Запуск: php mailer.php [--test]\n");
    exit(1);
}
if (!is_file(__DIR__.'/config.php')) {
    fwrite(STDERR,"Создайте config.php рядом с mailer.php.\n");
    exit(1);
}
try {
    $cfg = settings();
    if ($mode === '--test') {
        sendLetter($cfg, 'Проверка почты сайта', 'Проверочное письмо без данных абонента.');
        exit("SMTP-сервер принял тестовое письмо.\n");
    }
} catch (Throwable $e) {
    fwrite(STDERR,"Проверьте настройки SMTP, адреса, доступ к серверу и пароль приложения.\n");
    exit(1);
}
if (($cfg['live'] ?? false) !== true) exit;
$store = requests();
$lock = fopen(__DIR__.'/private/mailer.lock','c');
if (!flock($lock, LOCK_EX|LOCK_NB)) exit;
$failed = false;
date_default_timezone_set('Europe/Samara');
foreach ($store->pending('mail', time()) as $row) {
    $id = $row['id'];
    $body = "Дата (Тольятти): ".date('d.m.Y H:i',$row['created'])."\n".
            ($row['client'] ? "Имя: ".$row['client']."\n" : '').
            "Телефон: ".$row['phone']."\nАдрес: ".$row['address']."\nТариф: ".$row['plan']."\n".
            "Согласие на обработку данных получено.";
    try {
        sendLetter($cfg,"Заявка №$id на подключение",$body,$row);
        $ok = true;
    } catch (Throwable $e) {
        $failed = true;
        $ok = false;
        $delay = retryDelay($row['attempts']);
        fwrite(STDERR,"Заявка №$id не доставлена. Повтор через $delay сек. Проверьте SMTP.\n");
    }
    $store->finish('mail', [$row], $ok);
}
exit($failed ? 1 : 0);
