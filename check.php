<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/store.php';

$errors = 0;
function checkSite(bool $ok, string $description): void {
    global $errors;
    if (!$ok) ++$errors;
    echo ($ok ? '[OK] ' : '[!] ').$description."\n";
}
checkSite(PHP_VERSION_ID >= 80200, 'PHP CLI '.PHP_VERSION.' (нужен PHP 8.2 или новее)');
checkSite(extension_loaded('openssl'), 'openssl');
$hasConfig = is_file(__DIR__.'/config.php');
checkSite($hasConfig, 'config.php');
if ($hasConfig) {
    try {
        $cfg = settings();
        checkSite(true, 'Поля SMTP заполнены. Для проверки доставки используйте mailer.php --test');
    } catch (Throwable $e) {
        checkSite(false,'Проверьте заполнение полей SMTP');
        $cfg = require __DIR__.'/config.php';
    }
    echo ($cfg['live'] ?? false) === true ? "Приём заявок включён\n" : "Приём заявок выключен\n";
    if (($cfg['max_enabled'] ?? false) === true) {
        checkSite((bool)ini_get('allow_url_fopen'), 'allow_url_fopen для MAX');
        checkSite((bool)preg_match('/^[!-~]+$/D',$cfg['max_token'] ?? ''), 'Токен MAX задан');
        checkSite((bool)preg_match('/^-?[1-9][0-9]{0,18}$/D',(string)($cfg['max_chat_id'] ?? '')), 'Формат ID группы MAX');
    } else echo "Уведомления MAX выключены\n";
}
try {
    $store = requests();
    $statsByChannel = $store->stats();
    $format = $store instanceof JsonRequests ? 'JSON (private/requests.json)' : 'SQLite (private/requests.sqlite)';
    checkSite(true,'Хранилище заявок — '.$format);
    foreach ($statsByChannel as $name=>$stats) {
        echo "$name — ожидают отправки: {$stats['total']}, из них с повторами: {$stats['retries']}\n";
    }
} catch (Throwable $e) {
    checkSite(false, 'Проверьте права на private и целостность хранилища. '.$e->getMessage());
}
exit($errors ? 1 : 0);
