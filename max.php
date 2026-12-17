<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !is_file(__DIR__.'/config.php')) exit;
require __DIR__.'/store.php';

function sendMax(string $chat, string $token, string $text): bool {
    $options = stream_context_create(['http'=>[
        'method'=>'POST', 'timeout'=>8, 'follow_location'=>0,
        'header'=>["Authorization: ".$token, 'Content-Type: application/json'],
        'content'=>json_encode(['text'=>$text],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)
    ]]);
    $response = @file_get_contents('https://platform-api2.max.ru/messages?chat_id='.$chat,false,$options);
    if ($response === false || !preg_match('~^HTTP/\S+ 200\b~',$http_response_header[0] ?? '')) return false;
    $result = json_decode($response,true);
    return !empty($result['message']['body']['mid']);
}

$cfg = require __DIR__.'/config.php';
if (empty($cfg['live']) || empty($cfg['max_enabled'])) exit;
$chat = (string)($cfg['max_chat_id'] ?? '');
$token = $cfg['max_token'] ?? '';
if (!preg_match('/^-?[1-9][0-9]{0,18}$/D',$chat) || !preg_match('/^[!-~]+$/D',$token)) {
    fwrite(STDERR,"Проверьте настройки чата и токен MAX.\n");
    exit(1);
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
