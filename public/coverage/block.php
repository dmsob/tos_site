<section id="address" class="coverage" aria-labelledby="coverage-title">
 <div class="wrap service-area">
  <div class="where">
   <h1 id="coverage-title">Зона покрытия<br><span>в Тольятти</span></h1>
   <p>Выберите район, чтобы увидеть зону покрытия и проверить адрес вашего дома.</p>
   <div class="areas" role="group" aria-label="Показать на карте">
    <button type="button" data-zone="all" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3 5l6-2 6 2 6-2v16l-6 2-6-2-6 2zM9 3v16m6-14v16"/></svg>Все районы</button>
   </div>
  </div>
  <figure class="map-panel">
   <div class="atlas">
    <div id="atlas" role="region" aria-label="Интерактивная карта покрытия. Выберите район кнопками или на карте."></div>
    <div class="key"><i></i>Зона покрытия</div>
    <button type="button" class="expand" aria-label="Развернуть карту" title="Развернуть карту" aria-pressed="false">
     <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5m6 0h5v5M4 15v5h5m6 0h5v-5"/></svg><?=icon('close')?>
    </button>
    <button type="button" class="recenter" title="Вернуться к выбранной зоне" aria-label="Вернуться к выбранной зоне">
     <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="7.5"/><path d="M12 2v3m10 7h-3m-7 10v-3M2 12h3"/><circle cx="12" cy="12" r="2" fill="currentColor"/></svg>
    </button>
   </div>
   <figcaption>
    <span><?=icon('shield')?>Границы примерные. Возможность подключения уточним по адресу.</span>
    <a id="ya-place" href="https://yandex.ru/maps/240/tolyatti/" target="_blank" rel="noopener">Яндекс Карты <?=icon('arrow')?></a>
   </figcaption>
  </figure>
  <div class="lookup">
   <div class="area-card">
    <div class="area-name"><h2 id="district" aria-live="polite"></h2><span><?=icon('wifi')?>Оптоволокно</span></div>
    <p>Выберите улицу или введите её название ниже.</p>
    <div id="streets" role="group" aria-label="Примеры улиц"></div>
   </div>
   <form class="quick check-house" method="post" action="#" autocomplete="off">
    <input type="hidden" name="address">
    <label><?=icon('pin')?><input name="street" list="roads" aria-label="Улица" placeholder="Улица" maxlength="95" required></label>
    <datalist id="roads"></datalist>
    <input name="house" aria-label="Номер дома" placeholder="№ дома" pattern=".*[0-9].*" title="Введите номер дома" maxlength="16" required>
    <button type="submit" class="primary">Проверить <?=icon('arrow')?></button>
   </form>
   <p class="ask">Нет вашей улицы? <button type="button" class="manual">Оставьте заявку</button> на проверку адреса.</p>
  </div>
 </div>
</section>
