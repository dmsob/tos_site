<?php
declare(strict_types=1);

// The demo in public/demo.js exports the same columns.
function requestCsv(array $r): string {
    $headers = ['ID заявки','Дата и время (Тольятти)','Имя','Телефон','Адрес','Тариф','Скорость, Мбит/с','Стоимость, ₽/мес'];
    $phone = preg_replace('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/','8 ($1) $2-$3-$4',$r['phone']);
    $created = (new DateTimeImmutable('@'.$r['created']))->setTimezone(new DateTimeZone('Europe/Samara'));
    $row = ['TOS-'.$r['id'],$created->format('d.m.Y H:i'),$r['client'] ?? '',$phone,$r['address'],
            $r['tariff'] ?? $r['plan'],$r['speed'] ?? '',$r['price'] ?? ''];
    $csv = "\xEF\xBB\xBF";
    foreach ([$headers,$row] as $line) {
        $cells = [];
        foreach ($line as $value) {
            $text = str_replace(["\r","\n","\t"],' ',(string)$value);
            // Excel evaluates some leading characters even in quoted fields.
            if (preg_match('/^[\s\p{Cf}]*[=+@＝＋＠－-]/u',$text)) $text = "'".$text;
            $cells[] = '"'.str_replace('"','""',$text).'"';
        }
        $csv .= implode(';',$cells)."\r\n";
    }
    return $csv;
}
