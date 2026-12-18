<?php
// Скопируйте в config.php вне public. Никогда не отдавайте этот файл через веб-сервер.
return [
    'live' => false,
    'max_enabled' => false, // уведомлять только о новых заявках
    'max_chat_id' => '',    // числовой идентификатор закрытого чата MAX
    'max_token' => getenv('TOS_MAX_TOKEN') ?: '', // либо вставьте токен в последние кавычки только в закрытом config.php
    'recipient' => 'info@tltopticstroy.ru',   // адрес отдела подключений
    'host' => '',        // SMTP-сервер
    'port' => 465,
    'tls' => 'ssl',      // ssl для порта 465 или tls для STARTTLS на 587
    'user' => '',        // логин SMTP
    'password' => getenv('TOS_SMTP_PASSWORD') ?: '',    // пароль приложения
    'from' => '',        // разрешённый почтовым сервисом адрес отправителя
];
