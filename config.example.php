<?php
// Скопируйте в config.php вне public. Никогда не отдавайте этот файл через веб-сервер.
return [
    'live' => false,
    'recipient' => 'info@tltopticstroy.ru',   // адрес отдела подключений
    'host' => '',        // SMTP-сервер
    'port' => 465,
    'tls' => 'ssl',      // ssl для порта 465 или tls для STARTTLS на 587
    'user' => '',        // логин SMTP
    'password' => '',    // пароль приложения
    'from' => '',        // разрешённый почтовым сервисом адрес отправителя
];
