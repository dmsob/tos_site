<?php
require __DIR__.'/../plans.php';
require __DIR__.'/../icons.php';
$night = ($_GET['v'] ?? 'a') === 'b';
$demo = demo();
$coverage = $demo && ($_GET['v'] ?? '') === 'c';
$plans = plans();
function brand() { ?>
<a class="brand" href="#top" aria-label="ТольяттиОптикСтрой, в начало страницы"><img src="assets/logo.svg" alt="" width="54" height="47">ТольяттиОптикСтрой</a>
<?php }
function addressForm(){ ?>
<form class="quick">
  <label><?=icon('pin')?><input aria-label="Адрес подключения" autocomplete="street-address" name="address" placeholder="Улица и номер дома" maxlength="160" required minlength="3"></label>
  <button class="primary">Проверить адрес <?=icon('arrow')?></button>
</form>
<?php } ?>
<!doctype html>
<html lang="ru" class="<?=$night?'night':'light'?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#03142c">
<title>Интернет в частный дом в Тольятти от 700 ₽/мес — ТольяттиОптикСтрой</title>
<meta name="description" content="Подключение оптоволоконного интернета в частном секторе Тольятти. Безлимитные тарифы от 50 до 200 Мбит/с, пакеты с ТВ. Оставьте заявку на проверку адреса.">
<link rel="icon" href="assets/logo.svg">
<link rel="preload" href="assets/manrope.ttf" as="font" crossorigin>
<?php if (!$coverage): ?><link rel="preload" href="assets/house.webp" as="image">
<?php endif ?>
<link rel="stylesheet" href="style.css?v=7">
<script src="app.js?v=7" defer></script>
<?php if ($demo): ?><script src="demo.js?v=5" defer></script><?php endif ?>
<?php if ($coverage): ?>
<link rel="stylesheet" href="coverage/leaflet.css">
<link rel="stylesheet" href="coverage/block.css">
<script src="coverage/leaflet.js" defer></script>
<script src="coverage/city.js" defer></script>
<script src="coverage/zones.js" defer></script>
<script src="coverage/atlas.js" defer></script>
<script src="coverage/block.js" defer></script>
<?php endif ?>
</head>
<body id="top">
<header>
 <div class="wrap bar">
 <?php brand() ?>
 <nav id="nav"><?php if ($coverage): ?><a href="#address" class="active-area">Покрытие</a><?php endif ?><a href="#plans">Тарифы</a><a href="#steps">Подключение</a><?php if (!$coverage): ?><a href="#fiber">Почему оптика</a><?php endif ?><a href="#reviews">Отзывы</a><a href="#payment">Оплата</a><a href="#help">Поддержка</a><a href="#contacts">Контакты</a></nav>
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
    <p>Оптоволоконный интернет в Тольятти<br>от 700 ₽ в месяц</p>
    <?php addressForm() ?>
   <?php else: ?>
    <h1>Интернет<br>в частный дом<br><em>в Тольятти</em></h1>
    <p>Безлимитный интернет по оптоволокну<br>от <b>700 ₽</b> в месяц</p>
    <div class="actions"><a href="#address" class="primary">Проверить адрес <?=icon('arrow')?></a><a class="more" href="#plans">Выбрать тариф <?=icon('down')?></a></div>
   <?php endif ?>
  </div>
 </div>
 <div class="wrap features">
  <?php foreach([['speed','До 200 Мбит/с','Скорость интернета'],['infinity','Безлимит','На всех тарифах'],['tv','193 канала','В пакетах с ТВ'],['support','Поддержка','В Тольятти']] as [$ic,$title,$sub]): ?>
  <div><?=icon($ic)?><div><b><?=$title?></b><small><?=$sub?></small></div></div>
  <?php endforeach ?>
 </div>
</section>
<?php endif ?>
<div class="content">
<div class="wrap">
<?php if(!$night && !$coverage): ?>
<section id="address" class="address">
 <div><h2>Проверьте возможность подключения</h2>
 <p>Укажите адрес, и мы уточним, можно ли подключить ваш дом.</p>
 <?php addressForm() ?></div>
 <img src="assets/pin.webp" width="700" height="467" alt="">
</section>
<?php endif ?>
<section id="plans" class="section">
 <div class="section-top"><h2>Тарифы для дома</h2>
  <div class="switch" role="group" aria-label="Услуги">
   <button aria-pressed="true" data-type="net">Интернет</button>
   <button aria-pressed="false" data-type="tv">Интернет + ТВ</button>
  </div>
 </div>
 <div class="cards" aria-live="polite">
 <?php foreach ($plans as $id => $plan): $tv=$plan['type']==='tv'; $best=$plan['speed']===100; ?>
  <article class="plan <?=$best?'best':''?>" data-category="<?=$plan['type']?>" <?=$tv?'hidden':''?>>
   <?php if($best): ?><span class="tag">Рекомендуем</span><?php endif ?>
   <h3><?=$plan['name']?></h3>
   <div class="speed"><?=icon('speed')?><b><?=$plan['speed']?></b> Мбит/с</div>
   <p><?=$plan['use']?></p>
   <div class="included"><?=icon('ok')?>Безлимитный интернет</div>
   <?php if($tv): ?><div class="included"><?=icon('ok')?>193 ТВ-канала</div><?php endif ?>
   <div class="price"><b><?=number_format($plan['price'],0,',',' ')?> ₽</b> / мес</div>
   <button class="<?=$best?'primary':'outline'?>" data-order="<?=$id?>">Подключить</button>
  </article>
 <?php endforeach ?>
 </div>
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
<?php require __DIR__.'/../reviews.php'; ?>
<section id="help" class="section help">
 <div><h2>Вопросы и ответы</h2><p>Нужна помощь? Позвоните нам</p><a class="call" href="tel:+78002225269"><?=icon('phone')?>8 800 222-52-69</a></div>
 <div class="faq">
 <details><summary>Сколько стоит подключение? <?=icon('plus')?></summary><p>Стоимость зависит от адреса и работ на участке. <button class="link" data-order>Оставьте заявку</button>, и мы рассчитаем стоимость до выезда мастера. В тарифах указана ежемесячная плата.</p></details>
 <details><summary>Как выбрать скорость интернета? <?=icon('plus')?></summary><p>Для одного человека и повседневных задач обычно хватает 50 Мбит/с. Если несколько человек одновременно смотрят видео и работают из дома, рассмотрите 100–150 Мбит/с. Для большой семьи с несколькими телевизорами подойдёт 200 Мбит/с.</p></details>
 <details><summary>Что нужно для Wi-Fi в доме? <?=icon('plus')?></summary><p>Оптический кабель подключается к абонентскому терминалу. Для беспроводной сети понадобится роутер или терминал с Wi-Fi. Если у вас уже есть роутер, назовите его модель при звонке, и мы подскажем, подойдёт ли он.</p></details>
 <details id="payment"><summary>Как оплатить интернет? <?=icon('plus')?></summary><p>В приложении «СберБанк Онлайн» или банкомате СберБанка найдите ООО «ТольяттиОптикСтрой» по ИНН <strong>6324045228</strong>. Сверьте получателя, укажите лицевой счёт из договора и сумму. Платёж через банкомат поступит на следующий рабочий день.</p></details>
 <details><summary>Что делать, если пропал интернет? <?=icon('plus')?></summary><p>Проверьте питание роутера и оптического терминала. Перезагрузите их, не отсоединяя оптический кабель. Если связь не восстановилась, позвоните по номеру <a href="tel:+78002225269">8 800 222-52-69</a> и назовите адрес подключения.</p></details>
 </div>
</section>
<section id="contacts" class="section contacts">
 <div><h2>Контакты</h2>
 <a class="call" href="tel:+78002225269"><?=icon('phone')?>8 800 222-52-69</a>
 <p><?=icon('pin')?>Тольятти, ул. Герцена, 62, офис 403</p>
 <p><?=icon('clock')?>Пн–пт с 10:00 до 18:00</p>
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
  <?php brand() ?>
  <div class="docs" id="licenses">
   <a class="registry" href="https://rkn.gov.ru/activity/connection/register/license/p20000/?id=%D0%9B030-00114-77%2F00070385" target="_blank" rel="noopener noreferrer">
    <span>Лицензия № Л030-00114-77/00070385</span>
    <span>Реестр Роскомнадзора <?=icon('arrow')?></span>
   </a>
   <div class="scans">
    <?php for($i=1;$i<=3;$i++): ?>
    <a href="assets/lic<?=$i?>.jpg" target="_blank" rel="noopener">Лицензия <?=$i?></a>
    <?php endfor ?>
   </div>
  </div>
  <button class="outline" data-order>Оставить заявку</button>
 </div>
 <?php if ($demo) require __DIR__.'/../demo.php'; ?>
 <div class="foot-row"><span>© <?=date('Y')?> ООО «ТольяттиОптикСтрой» · ИНН 6324045228</span><a href="assets/privacy.pdf" target="_blank" rel="noopener">Политика обработки персональных данных</a></div>
</div></footer>
<dialog id="order" aria-labelledby="order-title">
 <button class="close" type="button" aria-label="Закрыть"><?=icon('close')?></button>
 <div id="entry">
 <h2 id="order-title">Заявка на подключение</h2>
 <p>Проверим адрес и позвоним вам, чтобы обсудить стоимость и сроки подключения.</p>
 <?php if($demo): ?><div class="demo">Демо-режим. Введите тестовые данные. Заявка останется в этой вкладке. Оператор её не получит.</div><?php endif ?>
 <form id="lead" action="request.php" method="post">
  <label>Имя <span class="optional">(необязательно)</span><input name="client" maxlength="60" autocomplete="given-name" placeholder="Как к вам обращаться"></label>
  <label>Адрес подключения<input name="address" required minlength="3" maxlength="160" autocomplete="street-address" placeholder="Улица и номер дома"></label>
  <label>Телефон<input name="phone" type="tel" autocomplete="tel" maxlength="25" required placeholder="+7 (___) ___-__-__"></label>
  <label>Тариф<select name="plan"><option value="">Нужна помощь с выбором</option>
  <?php foreach($plans as $id=>$plan): ?><option value="<?=$id?>" data-name="<?=$plan['name']?>" data-speed="<?=$plan['speed']?>" data-price="<?=$plan['price']?>"><?=$plan['name']?> · <?=$plan['speed']?> Мбит/с · <?=$plan['price']?> ₽</option><?php endforeach ?></select></label>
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
 <div id="result" hidden><div class="step-icon"><?=icon('ok')?></div><h2 tabindex="-1"></h2><p></p><button class="primary" type="button">Закрыть</button><?php if ($demo): ?><button class="link" data-dialog="requests" type="button">Открыть демо-заявки <?=icon('arrow')?></button><?php endif ?></div>
</dialog>
<?php if ($demo) require __DIR__.'/../demo-dialogs.php'; ?>
</body>
</html>
