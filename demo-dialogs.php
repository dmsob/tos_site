<dialog id="logos" class="preview-dialog" aria-labelledby="logos-title">
 <button class="close" type="button" aria-label="Закрыть"><?=icon('close')?></button>
 <h2 id="logos-title">Варианты логотипа</h2>
 <p>Выбор сохранится в этом браузере для всех <?=$story?'пяти':($gigabit?'четырёх':'трёх')?> вариантов сайта.</p>
 <div class="logo-grid">
 <?php foreach (['logo'=>'Сигнал','wave'=>'Оптическая волна','home'=>'Дом и волокно','shield'=>'Монограмма «ТОС»'] as $key=>$title): ?>
  <button type="button" data-logo="<?=$key?>" aria-pressed="false">
   <img src="assets/<?=$key?>.svg" width="86" height="75" alt="">
   <b><?=$title?></b>
   <small>Выбрать</small>
  </button>
 <?php endforeach ?>
 </div>
 <div class="logo-actions">
  <button type="button" data-logo="company" aria-pressed="true"><img class="company-logo" src="assets/tos.png" width="150" height="69" alt="ТольяттиОптикСтрой"><span>Логотип компании</span></button>
  <button type="button" class="primary" data-done>Готово</button>
 </div>
 <span role="status" class="sr-only"></span>
</dialog>
<dialog id="requests" class="preview-dialog" aria-labelledby="requests-title">
 <button class="close" type="button" aria-label="Закрыть"><?=icon('close')?></button>
 <h2 id="requests-title">Демо-заявки</h2>
 <p>Здесь видны только тестовые заявки из этой вкладки. После её закрытия список исчезнет. Уведомления отключены.</p>
 <div class="inbox-empty">
  <b>Пока нет заявок</b>
  <p>Добавьте пример или заполните форму на сайте тестовыми данными.</p>
  <button type="button" class="primary" id="sample">Добавить пример <?=icon('plus')?></button>
 </div>
 <div class="inbox-list" aria-live="polite"></div>
 <div class="inbox-actions" hidden>
  <button type="button" class="primary" data-export="csv">CSV для Excel</button>
  <button type="button" data-export="json">JSON</button>
  <button type="button" id="clear">Очистить</button>
 </div>
 <div class="inbox-confirm" hidden>
  <span>Удалить все демо-заявки?</span>
  <button type="button" id="cancel-clear">Отмена</button>
  <button type="button" id="confirm-clear">Удалить</button>
 </div>
</dialog>
