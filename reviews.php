<?php
// Снимок карточки компании. При обновлении проверьте дату и число оценок.
$reviewsUrl = 'https://yandex.ru/maps/org/tolyattiopticstroy/1335770843/reviews/';
$rating = 4.2;
$ratingCount = '84 оценки';
$ratingDate = '17.12.2026';
$reviews = [
    ['Елена М.', 'Е', '2025-04-23', '23 апреля 2025', 5,
     'Ребята молодцы. Все сделали быстро. Спасибо. Интернет в своем доме отлично работает.'],
    ['Алексей Е', 'А', '2024-11-08', '8 ноября 2024', 5,
     'Установил интернет в частный дом. Было меньше хороших отзывов чем сейчас. В итоге не пожалел. Ребята молодцы, растут!'],
    ['Анжела М.', 'А', '2023-11-09', '9 ноября 2023', 5,
     'Протянули все как попросила, хотя в самом доме были сложности по укладке кабеля. В целом я довольна.'],
];

function stars(float $value): string {
    $icons = str_repeat(icon('star'), 5);
    return '<span class="stars" aria-hidden="true">'.$icons.
           '<span style="width:'.($value*20).'%">'.$icons.'</span></span>';
}
?>
<section id="reviews" class="section reviews" aria-labelledby="reviews-title">
 <h2 id="reviews-title">Отзывы наших клиентов</h2>
 <div class="rating">
  <?=stars($rating)?>
  <strong><?=number_format($rating, 1, ',', '')?> из 5</strong>
  <a href="<?=$reviewsUrl?>" target="_blank" rel="noopener"><?=$ratingCount?> на Яндекс Картах</a>
  <small>на <?=$ratingDate?></small>
 </div>
 <div class="reviews-list">
 <?php foreach ($reviews as [$name, $initial, $date, $dateText, $score, $quote]): ?>
  <figure class="review">
   <div><?=stars($score)?><span class="sr-only"><?=$score?> из 5</span></div>
   <blockquote cite="<?=$reviewsUrl?>">«<?=$quote?>»</blockquote>
   <figcaption>
    <span class="initial" aria-hidden="true"><?=$initial?></span>
    <div><b><?=$name?></b><time datetime="<?=$date?>"><?=$dateText?></time></div>
   </figcaption>
  </figure>
 <?php endforeach ?>
 </div>
 <a class="outline" href="<?=$reviewsUrl?>" target="_blank" rel="noopener">Все отзывы на Яндекс Картах <?=icon('arrow')?></a>
</section>
