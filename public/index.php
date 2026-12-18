<?php
require __DIR__.'/../plans.php';
require __DIR__.'/../icons.php';
$demo = demo();
// The hosting archive contains only variant Д. Other layouts belong to previews.
$preview = $demo && is_file(__DIR__.'/../demo.php');
$offline = $demo && !$preview;
$variant = $preview ? ($_GET['v'] ?? 'e') : 'e';
$story = $variant === 'e';
$tools = $preview && !$story;
$gigabit = $story || $variant === 'd';
$night = $gigabit || $variant === 'b';
$coverage = $variant === 'c';
$plans = plans();
$speeds = array_column($plans, 'speed');
$maxSpeed = max($speeds);
$minPrice = min(array_column($plans, 'price'));
function brand(bool $demo) { ?>
<a class="brand" href="#top" aria-label="ТольяттиОптикСтрой, в начало страницы"><img class="company-logo" src="assets/tos.png" alt="ТольяттиОптикСтрой" width="238" height="110"><?php if ($demo): ?><span hidden>ТольяттиОптикСтрой</span><?php endif ?></a>
<?php } ?>
<!doctype html>
<html lang="ru" class="<?=$night?'night':'light'?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#03142c">
<title><?=$gigabit ? "До 1 Гбит/с по согласованию · " : ""?>Интернет в частный дом в Тольятти от <?=$minPrice?> ₽/мес — ТольяттиОптикСтрой</title>
<meta name="description" content="Подключение оптоволоконного интернета в частном секторе Тольятти. Безлимитные тарифы от <?=min($speeds)?> до <?=$maxSpeed?> Мбит/с. <?=$gigabit ? 'До 1000 Мбит/с на индивидуальных условиях.' : 'Оставьте заявку на подключение.'?>">
<link rel="icon" href="assets/bird.svg">
<link rel="preload" href="assets/manrope.ttf" as="font" crossorigin>
<?php if (!$coverage): ?><link rel="preload" href="assets/house.webp" as="image">
<?php endif ?>
<link rel="stylesheet" href="style.css?v=11">
<?php if ($gigabit): ?><link rel="stylesheet" href="gigabit/banner.css">
<?php endif ?>
<?php if ($story): ?><link rel="stylesheet" href="story/story.css">
<?php endif ?>
<script src="app.js?v=<?=$story?14:10?>" defer></script>
<?php if ($tools): ?><script src="demo.js?v=<?=$gigabit ? 12 : 11?>" defer></script><?php endif ?>
<?php if ($coverage): ?>
<link rel="stylesheet" href="coverage/leaflet.css">
<link rel="stylesheet" href="coverage/block.css?v=10">
<script src="coverage/leaflet.js" defer></script>
<script src="coverage/city.js" defer></script>
<script src="coverage/zones.js" defer></script>
<script src="coverage/atlas.js" defer></script>
<script src="coverage/block.js?v=10" defer></script>
<?php endif ?>
</head>
<body id="top">
<svg width="0" height="0" aria-hidden="true" style="position:absolute">
 <defs>
  <!-- Preserve the original artwork. Map the black lettering to white and the teal shades to blue. -->
  <filter id="brand-colors" color-interpolation-filters="sRGB">
   <feColorMatrix values="0 1 0 0 0  0 1 0 0 0  0 1 0 0 0  0 0 0 1 0"/>
   <feComponentTransfer>
    <feFuncR type="table" tableValues="1 1 .04 .06 .12 .42 .65"/>
    <feFuncG type="table" tableValues="1 1 .35 .53 .79 .96 1"/>
    <feFuncB type="table" tableValues="1 1 .95 1 1 1 1"/>
   </feComponentTransfer>
  </filter>
 </defs>
</svg>
<header>
 <div class="wrap bar">
 <?php brand($tools) ?>
 <nav id="nav"><?php if ($coverage): ?><a href="#coverage" class="active-area">Покрытие</a><?php endif ?><a href="#plans">Тарифы</a><a href="#steps">Подключение</a><?php if (!$coverage): ?><a href="#fiber">Почему оптика</a><?php endif ?><a href="#reviews">Отзывы</a><a href="#payment">Оплата</a><a href="#help">Поддержка</a><a href="#contacts">Контакты</a></nav>
 <a class="call" href="tel:+78002225269" aria-label="Позвонить 8 800 222-52-69"><?=icon('phone')?><span>8 800 222-52-69</span></a>
 <button class="outline" data-order>Оставить заявку</button>
 <button class="menu" aria-label="Меню" aria-controls="nav" aria-expanded="false"><?=icon('menu')?><?=icon('close')?></button>
 </div>
</header>
<main>
<?php if ($coverage): require __DIR__.'/coverage/block.php'; else: ?>
<section class="hero">
 <div class="scene">
  <div class="wrap hero-inner">
   <?php if($night): ?>
    <h1>Интернет<br>в частный дом.<br><em>Быстро и надёжно.</em></h1>
    <p>Оптоволоконный интернет в Тольятти<br>от <?=$minPrice?> ₽ в месяц</p>
   <?php else: ?>
    <h1>Интернет<br>в частный дом<br><em>в Тольятти</em></h1>
    <p>Безлимитный интернет по оптоволокну<br>от <b><?=$minPrice?> ₽</b> в месяц</p>
   <?php endif ?>
   <div class="actions">
    <button type="button" class="primary" data-order>Оставить заявку <?=icon('arrow')?></button>
    <a class="more" href="#plans">Выбрать тариф <?=icon('down')?></a>
   </div>
  </div>
 </div>
 <div class="wrap features">
  <?php foreach([['speed',"До $maxSpeed Мбит/с",'Скорость интернета'],['infinity','Безлимит','На всех тарифах'],['home','Оптоволокно','Прямо в дом'],['support','Поддержка','В Тольятти']] as [$ic,$title,$sub]): ?>
<?php if ($gigabit && $ic === 'speed'): ?>
  <div class="gigabit-feature"><?=icon('speed')?><button type="button" data-order="gigabit" aria-haspopup="dialog"><b>До 1 Гбит/с <?=icon('arrow')?></b><small>По согласованию</small></button></div>
  <?php else: ?>
  <div><?=icon($ic)?><div><b><?=$title?></b><small><?=$sub?></small></div></div>
<?php endif ?>
  <?php endforeach ?>
 </div>
</section>
<?php endif ?>
<div class="content">
<div class="wrap">
<?php if ($story) require __DIR__.'/story/signal.php'; ?>
<section id="plans" class="section">
<?php if ($story): ?>
 <div class="story-price">
  <h2>Тарифы для дома <span>от <?=number_format($minPrice / 30, 2, ',', ' ')?> ₽ в день</span></h2>
  <p>От <?=$minPrice?> ₽ в месяц. Цена за день рассчитана для месяца из 30 дней.</p>
 </div>
<?php else: ?>
 <h2>Тарифы для дома</h2>
<?php endif ?>
 <div class="cards">
 <?php foreach ($plans as $id => $plan): $best=$id==='net2'; ?>
  <article class="plan<?=$best?' best':''?>">
   <?php if($best): ?><span class="tag">Рекомендуем</span><?php endif ?>
   <h3><?=$plan['name']?></h3>
   <div class="speed"><?=icon('speed')?><b><?=$plan['speed']?></b> Мбит/с</div>
   <p><?=$plan['use']?></p>
   <div class="included"><?=icon('ok')?>Безлимитный интернет</div>
   <div class="price"><b><?=number_format($plan['price'],0,',',' ')?> ₽</b> / мес</div>
   <button class="<?=$best?'primary':'outline'?>" data-order="<?=$id?>">Подключить</button>
  </article>
 <?php endforeach ?>
 </div>
<?php if ($gigabit) require __DIR__.'/gigabit/banner.php'; ?>
</section>
<section id="steps" class="section steps">
 <h2>Как подключить интернет</h2>
 <div class="steps-list">
 <?php foreach([['edit','Оставьте заявку','Укажите адрес дома и номер телефона. Тариф можно выбрать позже.'],['phone','Обсудите условия','Мы проверим адрес, позвоним вам и согласуем стоимость и дату подключения.'],['wifi','Встретьте мастера','Мастер проведёт оптоволокно в дом и проверит соединение.']] as $i=>[$ic,$title,$sub]): ?>
 <article><div class="step-icon"><?=icon($ic)?></div><h3><?=$i+1?>. <?=$title?></h3><p><?=$sub?></p></article>
 <?php endforeach ?>
 </div>
 <button data-order class="primary">Оставить заявку <?=icon('arrow')?></button>
</section>
<section id="fiber" class="section fiber" aria-labelledby="fiber-title">
 <h2 id="fiber-title">Почему оптика, а не медь или 4G?</h2>
 <div class="cards">
  <article>
   <?=icon('shield')?>
   <h3>Защита от помех</h3>
   <p>По медным проводам идёт электрический сигнал, по оптоволокну — свет. Помехи от силовых кабелей ему не мешают.</p>
  </article>
  <article>
   <?=icon('tower')?>
   <h3>Связь без вышки</h3>
   <p>Кабель идёт прямо в дом. Скорость не зависит от уровня сигнала 4G и вечерней нагрузки на мобильную сеть.</p>
  </article>
  <article>
   <?=icon('pulse')?>
   <h3>Меньше задержек</h3>
   <p>По оптике задержка обычно ниже и стабильнее, чем по 4G. Это особенно заметно в онлайн-играх и при видеозвонках.</p>
  </article>
  <article>
   <?=icon('infinity')?>
   <h3>Честный безлимит</h3>
   <p>Смотрите кино, скачивайте игры и сохраняйте фото в облаке. На всех наших тарифах трафик без ограничений.</p>
  </article>
 </div>
</section>
<?php if ($story) require __DIR__.'/story/local.php'; ?>
<?php require __DIR__.'/../reviews.php'; ?>
<section id="help" class="section help">
 <div><h2>Вопросы и ответы</h2><p>Нужна помощь? Позвоните нам</p><a class="call" href="tel:+78002225269"><?=icon('phone')?>8 800 222-52-69</a></div>
 <div class="faq">
 <details><summary>Сколько стоит подключение? <?=icon('plus')?></summary><p>Стоимость зависит от адреса и работ на участке. <button class="link" data-order>Оставьте заявку</button>, и мы рассчитаем стоимость до выезда мастера. В тарифах указана ежемесячная плата.</p></details>
 <details><summary>Как выбрать скорость интернета? <?=icon('plus')?></summary><p>Для почты, соцсетей и просмотра видео подойдёт тариф на <?=$plans['net1']['speed']?> Мбит/с. Если несколько человек одновременно работают из дома и смотрят фильмы, рассмотрите <?=$plans['net2']['speed']?>–<?=$plans['net3']['speed']?> Мбит/с. Для большой семьи с множеством устройств можно выбрать <?=$maxSpeed?> Мбит/с.</p></details>
 <details><summary>Что нужно для Wi-Fi в доме? <?=icon('plus')?></summary><p>Оптический кабель подключается к абонентскому терминалу. Для беспроводной сети понадобится роутер или терминал с Wi-Fi. Если у вас уже есть роутер, назовите его модель при звонке, и мы подскажем, подойдёт ли он.</p></details>
 <details id="payment"><summary>Как оплатить интернет? <?=icon('plus')?></summary><p>В приложении «СберБанк Онлайн» или банкомате СберБанка найдите ООО «ТольяттиОптикСтрой» по ИНН <strong>6324045228</strong>. Сверьте получателя, укажите лицевой счёт из договора и сумму. Платёж через банкомат поступит на следующий рабочий день.</p></details>
 <details><summary>Что делать, если пропал интернет? <?=icon('plus')?></summary><p>Проверьте питание роутера и оптического терминала. Перезагрузите их, не отсоединяя оптический кабель. Если связь не восстановилась, позвоните по номеру <a href="tel:+78002225269">8 800 222-52-69</a> и назовите адрес подключения.</p></details>
 </div>
</section>
<?php if ($story) require __DIR__.'/story/terrace.php'; ?>
<section id="contacts" class="section contacts">
 <div><h2>Контакты</h2>
 <a class="call" href="tel:+78002225269"><?=icon('phone')?>8 800 222-52-69</a>
 <p><?=icon('pin')?>Тольятти, ул. Герцена, 62, офис 403</p>
 <p><?=icon('clock')?>Пн–пт с 09:00 до 20:00</p>
 <a class="link" href="https://yandex.ru/maps/?rtext=~53.536391%2C49.41751" target="_blank" rel="noopener">Построить маршрут <?=icon('arrow')?></a>
 </div>
 <div class="map">
  <span>Схема проезда</span>
  <button class="primary" id="map-toggle"><?=icon('pin')?>Открыть карту</button>
  <iframe hidden title="Офис ТольяттиОптикСтрой на карте Тольятти" data-src="https://yandex.ru/map-widget/v1/?ll=49.41751%2C53.536391&amp;z=16&amp;pt=49.41751%2C53.536391%2Cpm2blm&amp;scroll=false" allowfullscreen></iframe>
 </div>
</section>
</div>
</div>
</main>
<footer><div class="wrap">
 <div class="foot-row">
  <?php brand($tools) ?>
  <div class="docs" id="licenses">
   <a class="registry" href="https://rkn.gov.ru/activity/connection/register/license/p20000/?id=%D0%9B030-00114-77%2F00070385" target="_blank" rel="noopener noreferrer">
    <span>Лицензия № Л030-00114-77/00070385</span>
    <span>Реестр Роскомнадзора <?=icon('arrow')?></span>
   </a>
  </div>
  <button class="outline" data-order>Оставить заявку</button>
 </div>
 <?php if ($tools) require __DIR__.'/../demo.php'; ?>
 <div class="foot-row"><span>© <?=date('Y')?> ООО «ТольяттиОптикСтрой» · ИНН 6324045228</span><a href="assets/privacy.pdf" target="_blank" rel="noopener">Политика обработки персональных данных</a></div>
</div></footer>
<dialog id="order" aria-labelledby="order-title">
 <button class="close" type="button" aria-label="Закрыть"><?=icon('close')?></button>
 <div id="entry">
 <h2 id="order-title">Заявка на подключение</h2>
<?php if ($offline): ?>
 <div class="phone-only"><p>Сейчас заявки принимаем по телефону. <a class="link" href="tel:+78002225269">8 800 222-52-69</a></p></div>
<?php else: ?>
 <p>Проверим адрес и позвоним вам, чтобы обсудить стоимость и сроки подключения.</p>
<?php if ($gigabit): ?>
 <p class="gigabit-note">Уточним, доступна ли скорость до&nbsp;1000&nbsp;Мбит/с по вашему адресу. Стоимость согласуем по телефону.</p>
<?php endif ?>
 <?php if($preview): ?><div class="demo">Демо-режим. Введите тестовые данные. <?=$tools?'Заявка останется в этой вкладке. Оператор её не получит.':'Форма только проверяет заполнение. Заявка не отправляется.'?></div><?php endif ?>
<?php endif ?>
 <form id="lead" action="request.php" method="post"<?=$offline?' hidden':''?>>
  <label>Имя <span class="optional">(необязательно)</span><input name="client" maxlength="60" autocomplete="given-name" placeholder="Как к вам обращаться"></label>
  <label>Адрес подключения<input name="address" required minlength="3" maxlength="160" autocomplete="street-address" placeholder="Улица и номер дома"></label>
  <label>Телефон<input name="phone" type="tel" autocomplete="tel" maxlength="25" required placeholder="+7 (___) ___-__-__"></label>
  <label><?=$gigabit?'Вариант подключения':'Тариф'?><select name="plan"><option value="">Нужна помощь с выбором</option>
  <?php foreach($plans as $id=>$plan): ?><option value="<?=$id?>" data-name="<?=$plan['name']?>" data-speed="<?=$plan['speed']?>" data-price="<?=$plan['price']?>"><?=$plan['name']?> · <?=$plan['speed']?> Мбит/с · <?=$plan['price']?> ₽</option><?php endforeach ?><?php if ($gigabit): ?>
  <option value="gigabit" data-name="По согласованию" data-speed="1000">До 1 Гбит/с · по согласованию</option>
  <?php endif ?></select></label>
  <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
  <div class="consent">
   <label class="agree">
    <input name="consent" value="yes" type="checkbox" autocomplete="off" required>
    <span>Даю согласие на обработку моих персональных данных</span>
   </label>
   <div class="consent-docs">
    <a href="assets/consent.pdf" target="_blank" rel="noopener">Текст согласия</a>
    <a href="assets/privacy.pdf" target="_blank" rel="noopener">Политика обработки данных</a>
   </div>
  </div>
  <div class="error" role="alert"></div>
  <button class="primary"><?=$demo?'Проверить форму':'Отправить заявку'?> <?=icon('arrow')?></button>
 </form>
 </div>
 <div id="result" hidden><div class="step-icon"><?=icon('ok')?></div><h2 tabindex="-1"></h2><p></p><button class="primary" type="button">Закрыть</button><?php if ($tools): ?><button class="link" data-dialog="requests" type="button">Открыть демо-заявки <?=icon('arrow')?></button><?php endif ?></div>
</dialog>
<?php if ($tools) require __DIR__.'/../demo-dialogs.php'; ?>
</body>
</html>
