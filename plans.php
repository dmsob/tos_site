<?php
function plans(): array {
    $plans = [];
    foreach ([
        1 => [100, 700, 'Для почты, соцсетей и видео'],
        2 => [200, 850, 'Для работы из дома и сериалов'],
        3 => [300, 1000, 'Для игр и фильмов в 4K'],
        4 => [400, 1300, 'Для большой семьи и умного дома'],
    ] as $n => [$speed, $price, $use]) {
        $plans['net'.$n] = [
            'name' => 'Безлимитный '.$n,
            'speed' => $speed, 'price' => $price, 'use' => $use
        ];
    }
    return $plans;
}
function demo(): bool {
    return !is_file(__DIR__.'/config.php') || ((require __DIR__.'/config.php')['live'] ?? false) !== true;
}
