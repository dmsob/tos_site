<?php
declare(strict_types=1);
ini_set('display_errors','0');
require __DIR__.'/../plans.php';
require __DIR__.'/../store.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function field(string $name): string {
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) reply(400, ['error'=>'Проверьте введённые данные.']);
    return trim($v);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405,['error'=>'Отправьте форму с сайта.']);
if (($_SERVER['HTTP_X_FORM'] ?? '') !== 'request' || field('website') !== '') {
    reply(403, ['error'=>'Обновите страницу и попробуйте ещё раз.']);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) reply(413,['error'=>'Проверьте длину полей.']);
$client = field('client');
if (!preg_match('/^[^\x00-\x1F\x7F]{0,60}$/uD',$client)) {
    reply(422,['error'=>'Проверьте имя. Допустимо до 60 символов.']);
}
$address = field('address');
$raw = field('phone');
$plan = field('plan');
$plans = plans();
if (!preg_match('/^[^\x00-\x1F\x7F]{3,160}$/uD',$address) ||
    !preg_match('/[а-яёa-z]/iu',$address) || !preg_match('/[0-9]/',$address)) {
    reply(422, ['error'=>'Укажите улицу и номер дома.']);
}
$phone = preg_replace('/[^0-9]/','',$raw);
if (!preg_match('/^[+0-9() -]{10,25}$/D',$raw) || !preg_match('/^(?:[78])?[3489][0-9]{9}$/D',$phone)) {
    reply(422, ['error'=>'Проверьте номер телефона.']);
}
if ($plan !== '' && !isset($plans[$plan]) && $plan !== 'gigabit') reply(422,['error'=>'Проверьте тариф.']);
if (field('consent') !== 'yes') reply(422,['error'=>'Для заявки нужно согласие на обработку данных.']);

if (demo()) {
    if (is_file(__DIR__.'/../demo.php')) reply(200,['ok'=>true,'demo'=>true]);
    reply(503,['error'=>'Приём заявок временно приостановлен. Позвоните 8 800 222-52-69.']);
}
try {
    $description = 'Помочь выбрать тариф';
    if ($plan === 'gigabit') {
        $description = 'До 1000 Мбит/с · По согласованию';
        $plans[$plan] = ['name'=>'По согласованию', 'speed'=>1000, 'price'=>null];
    } elseif ($plan !== '') {
        $p = $plans[$plan];
        $description = $p['name'].' · '.$p['speed'].' Мбит/с · '.$p['price'].' ₽ в месяц';
    }
    $id = saveRequest('+7'.substr($phone,-10),$address,$description,$client,$plans[$plan] ?? null, __DIR__.'/assets/consent.pdf');
    if (!$id) reply(429,['error'=>'Слишком много заявок. Попробуйте через 10 минут или позвоните 8 800 222-52-69.']);
    reply(201,['ok'=>true,'id'=>$id]);
} catch (Throwable $e) {
    error_log('Ошибка записи заявки: '.get_class($e));
    reply(503,['error'=>'Не удалось сохранить заявку. Позвоните 8 800 222-52-69 или попробуйте позже.']);
}
