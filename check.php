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
foreach (['openssl','pdo_sqlite'] as $module) checkSite(extension_loaded($module), $module);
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
    $db = db();
    $db->exec('BEGIN IMMEDIATE');
    $db->exec('ROLLBACK');
    checkSite(true,'Доступ к SQLite из PHP CLI');
    foreach (['Почта'=>'requests WHERE sent IS NULL','MAX'=>'max_queue'] as $name=>$source) {
        $stats = $db->query("SELECT COUNT(*) AS total, COUNT(CASE WHEN attempts>0 THEN 1 END) AS retries FROM $source")->fetch();
        echo "$name — ожидают отправки: {$stats['total']}, из них с повторами: {$stats['retries']}\n";
    }
} catch (Throwable $e) { checkSite(false, 'Проверьте pdo_sqlite и права на каталог private'); }
exit($errors ? 1 : 0);
