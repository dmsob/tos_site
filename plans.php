<?php
function plans(): array {
    $plans = [];
    $uses = ['Для почты, соцсетей и видео', 'Для работы из дома и сериалов', 'Для игр и фильмов в 4K', 'Для большой семьи и умного дома'];
    foreach (['net' => [700,850,1000,1300], 'tv' => [980,1130,1280,1580]] as $type => $prices) {
        foreach ($prices as $i => $price) {
            $n = $i+1;
            $plans[$type.$n] = [
                'name' => ($type === 'tv' ? 'Интернет-ТВ ' : 'Безлимитный ').$n,
                'type' => $type, 'speed' => 50*$n, 'price' => $price, 'use' => $uses[$i]
            ];
        }
    }
    return $plans;
}
function demo(): bool {
    return !is_file(__DIR__.'/config.php') || empty((require __DIR__.'/config.php')['live']);
}
