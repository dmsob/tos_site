<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/store.php';

function failMax(string $message): never {
    fwrite(STDERR, $message."\n");
    exit(1);
}

function maxApi(string $token, string $route, ?string $text = null): ?array {
    $http = [
        'method'=>$text === null ? 'GET' : 'POST', 'timeout'=>10, 'follow_location'=>0,
        'header'=>["Authorization: ".$token, 'Content-Type: application/json']
    ];
    if ($text !== null) $http['content'] = json_encode(['text'=>$text],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $options = stream_context_create(['http'=>$http]);
    $response = @file_get_contents('https://platform-api2.max.ru/'.$route,false,$options);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    if ($response === false || !preg_match('~^HTTP/\S+ 200\b~',$headers[0] ?? '')) {
        $status = preg_match('~^HTTP/\S+ (\d{3})~',$headers[0] ?? '',$m) ? 'HTTP '.$m[1] : 'нет ответа по HTTPS';
        fwrite(STDERR,"MAX — $status. Проверьте доступ к API, сертификаты и настройки бота.\n");
        return null;
    }
    $json = json_decode($response,true,512,JSON_BIGINT_AS_STRING);
    return is_array($json) ? $json : null;
}

function sendMax(string $chat, string $token, string $text): bool {
    $result = maxApi($token, 'messages?chat_id='.$chat, $text);
    return !empty($result['message']['body']['mid']);
}

$mode = $argv[1] ?? '';
if (!in_array($mode, ['', '--chat-id', '--test'], true)) failMax('Запуск: php max.php [--chat-id | --test]');
if (!is_file(__DIR__.'/config.php')) failMax('Создайте config.php рядом с max.php.');
$cfg = require __DIR__.'/config.php';
if ($mode === '' && (($cfg['live'] ?? false) !== true || ($cfg['max_enabled'] ?? false) !== true)) exit;
$token = $cfg['max_token'] ?? '';
if (!preg_match('/^[!-~]+$/D',$token)) failMax('Проверьте max_token или переменную TOS_MAX_TOKEN.');
if (!ini_get('allow_url_fopen')) failMax('Для MAX включите allow_url_fopen в PHP CLI.');

if ($mode === '--chat-id') {
    // One-time setup on a dedicated bot. Never acknowledge updates or display chat contents.
    $data = maxApi($token, 'updates?timeout=0&types=bot_added');
    if ($data === null) exit(1);
    $found = false;
    foreach ($data['updates'] ?? [] as $update) {
        if (($update['update_type'] ?? '') !== 'bot_added') continue;
        $id = (string)($update['chat_id'] ?? '');
        if (preg_match('/^-?[1-9][0-9]{0,18}$/D',$id)) {
            echo "chat_id = $id\n";
            $found = true;
        }
    }
    if (!$found) failMax('Событие bot_added не найдено. Добавьте отдельного бота в нужную группу и сразу повторите команду. Для бота с Webhook используйте ID из обработчика событий.');
    exit;
}
$chat = (string)($cfg['max_chat_id'] ?? '');
if (!preg_match('/^-?[1-9][0-9]{0,18}$/D',$chat)) failMax('Проверьте max_chat_id.');
if ($mode === '--test') {
    if (!sendMax($chat,$token,'Проверка уведомлений сайта ТольяттиОптикСтрой. Это тест, заявки нет.')) failMax('MAX не подтвердил тестовое сообщение.');
    exit("MAX принял сообщение. Проверьте нужную группу.\n");
}

$db = db();
$lock = fopen(__DIR__.'/private/max.lock','c');
if (!flock($lock,LOCK_EX|LOCK_NB)) exit;
$now = time();
$stmt = $db->prepare('SELECT q.id, q.attempts FROM max_queue q JOIN requests r ON r.id=q.id
                      WHERE q.next_try<=? AND r.created>? ORDER BY q.id LIMIT 20');
$stmt->execute([$now,$now-30*86400]);
$batch = $stmt->fetchAll();
if (!$batch) exit;

// Only request numbers leave the server. Send one message per cron run.
$text = count($batch) === 1 ? 'Новая заявка на подключение №' : 'Новые заявки на подключение №';
$ok = sendMax($chat,$token,$text.implode(', №',array_column($batch,'id')));
$db->beginTransaction();
foreach ($batch as $row) {
    if ($ok) {
        $db->prepare('DELETE FROM max_queue WHERE id=?')->execute([$row['id']]);
    } else {
        $delay = min(3600,60*2**min((int)$row['attempts'],6));
        $db->prepare('UPDATE max_queue SET attempts=attempts+1, next_try=? WHERE id=?')
           ->execute([time()+$delay,$row['id']]);
    }
}
$db->commit();
if (!$ok) {
    fwrite(STDERR,"MAX не подтвердил отправку. Запланирован повтор.\n");
    exit(1);
}
