'use strict';
(() => {
  const get = selector => document.querySelector(selector);
  const logoPanel = get('#logos');
  const inbox = get('#requests');
  const logoKey = 'tos.logo.v2';
  const inboxKey = 'tos.demo.inbox.v1';
  const favicon = get('link[rel="icon"]');
  const companyIcon = favicon.getAttribute('href');
  const choices = [...logoPanel.querySelectorAll('[data-logo]')];
  let items = [];

  function selectLogo(key) {
    const choice = choices.find(b => b.dataset.logo === key) || get('[data-logo="company"]');
    const src = choice.querySelector('img').getAttribute('src');
    const original = choice.dataset.logo === 'company';
    document.querySelectorAll('.brand img').forEach(img => {
      img.src = src;
      img.classList.toggle('company-logo',original);
      img.alt = original ? 'ТольяттиОптикСтрой' : '';
      img.nextElementSibling.hidden = original;
    });
    favicon.href = original ? companyIcon : src;
    for (const button of choices) {
      const picked = button === choice;
      button.setAttribute('aria-pressed', String(picked));
      const text = button.querySelector('small');
      if (text) text.textContent = picked ? 'Выбран сейчас' : 'Выбрать';
    }
    get('[data-logo="company"] span').textContent = original ? 'Выбран логотип компании' : 'Вернуть логотип компании';
    logoPanel.querySelector('[role="status"]').textContent = original ? 'Логотип компании' : choice.querySelector('b').textContent;
  }
  function restoreLogo() {
    try { selectLogo(localStorage.getItem(logoKey)); } catch { selectLogo('company'); }
  }
  choices.forEach(button => button.onclick = () => {
    selectLogo(button.dataset.logo);
    try { localStorage.setItem(logoKey,button.dataset.logo); }
    catch { logoPanel.querySelector('p').textContent = 'Хранилище браузера недоступно. Выбор действует до перезагрузки.'; }
  });
  restoreLogo();
  window.addEventListener('storage', e => { if (e.key === logoKey) restoreLogo(); });
  window.addEventListener('pageshow',restoreLogo);

  for (const panel of [logoPanel, inbox]) {
    panel.querySelectorAll('.close,[data-done]').forEach(b => b.onclick = () => panel.close());
    panel.onclick = e => {
      if (e.target !== panel) return;
      const rect = panel.getBoundingClientRect();
      if (e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom) panel.close();
    };
  }
  function show(panel) {
    if (get('#order').open) get('#order').close();
    panel.showModal();
    if (panel === logoPanel) panel.querySelector('[aria-pressed="true"]').focus();
  }
  document.querySelectorAll('[data-dialog]').forEach(b => b.onclick = () => show(document.getElementById(b.dataset.dialog)));

  const dateTime = new Intl.DateTimeFormat('ru-RU', {
    timeZone:'Europe/Samara',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'
  });
  const list = get('.inbox-list');
  const actions = get('.inbox-actions');
  const confirmClear = get('.inbox-confirm');
  const addLine = (parent,tag,text) => {
    const element = document.createElement(tag);
    element.textContent = text;
    parent.append(element);
  };
  function render() {
    get('#inbox-count').textContent = items.length;
    get('.inbox-empty').hidden = items.length > 0;
    actions.hidden = items.length === 0;
    confirmClear.hidden = true;
    list.replaceChildren();
    for (const row of items) {
      const article = document.createElement('article');
      addLine(article,'small',row.id+' · '+row.date);
      addLine(article,'b',[row.client,row.phone].filter(Boolean).join(' · '));
      addLine(article,'div',row.address);
      const details = row.price ? row.plan+' · '+row.speed+' Мбит/с · '+row.price+' ₽/мес'
                    : row.speed ? 'До '+row.speed+' Мбит/с · '+row.plan : row.plan;
      addLine(article,'div',details);
      list.append(article);
    }
  }
  function save() {
    try {
      if (items.length) sessionStorage.setItem(inboxKey,JSON.stringify(items));
      else sessionStorage.removeItem(inboxKey);
    } catch { inbox.querySelector('p').textContent = 'Список доступен до перезагрузки страницы. Уведомления отключены.'; }
    render();
  }
  function restoreInbox() {
    try {
      const stored = JSON.parse(sessionStorage.getItem(inboxKey) || '[]');
      if (Array.isArray(stored)) items = stored.filter(row => row && typeof row.id === 'string');
    } catch { /* In-memory demo when storage is unavailable. */ }
    render();
  }
  restoreInbox();
  window.addEventListener('pageshow',e => { if (e.persisted) restoreInbox(); });
  function add(client,number,address,option) {
    const phone = number.replace(/\D/g,'').slice(-10).replace(/(\d{3})(\d{3})(\d{2})(\d{2})/,'8 ($1) $2-$3-$4');
    const {name, speed, price} = option.dataset;
    const date = dateTime.format(new Date()).replace(',','');
    const id = 'DEMO-' + crypto.getRandomValues(new Uint32Array(1))[0].toString(16).toUpperCase().padStart(8,'0');
    items.unshift({id,date,client,phone,address,plan:name || 'Помочь выбрать тариф',speed:speed || '',price:price || ''});
    save();
  }
  const form = get('#lead');
  form.addEventListener('demo-request', () => {
    const f = form.elements;
    add(f.client.value.trim(), f.phone.value, f.address.value.trim(), f.plan.selectedOptions[0]);
  });
  get('#sample').onclick = () => {
    add('Тестовая заявка','80000000000','ул. Примерная, 12',get('option[value="net2"]'));
    get('[data-export="csv"]').focus();
  };
  get('#clear').onclick = () => {
    actions.hidden = true;
    confirmClear.hidden = false;
    get('#cancel-clear').focus();
  };
  get('#cancel-clear').onclick = () => { render(); get('#clear').focus(); };
  get('#confirm-clear').onclick = () => { items = []; save(); get('#sample').focus(); };
  inbox.onclose = render;

  // Keep the same column order and text escaping as billing.php.
  const columns = ['ID заявки','Дата и время (Тольятти)','Имя','Телефон','Адрес','Тариф','Скорость, Мбит/с','Стоимость, ₽/мес'];
  function csvCell(value) {
    let text = String(value).replace(/[\r\n\t]/g,' ');
    if (/^[\s\p{Cf}]*[=+@\-＝＋＠－]/u.test(text)) text = "'" + text;
    return '"' + text.replace(/"/g,'""') + '"';
  }
  function download(type) {
    const csv = type === 'csv';
    const rows = items.map(r => [r.id,r.date,r.client,r.phone,r.address,r.plan,r.speed,r.price]);
    const data = csv ? '\uFEFF' + [columns,...rows].map(row => row.map(csvCell).join(';')).join('\r\n') + '\r\n'
                     : JSON.stringify(items,null,2);
    const url = URL.createObjectURL(new Blob([data],{type:csv ? 'text/csv;charset=utf-8' : 'application/json'}));
    const a = document.createElement('a');
    a.download = 'tos-demo.'+type;
    a.href = url;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url),30000);
  }
  document.querySelectorAll('[data-export]').forEach(b => b.onclick = () => download(b.dataset.export));
  if (location.hash === '#logos') show(logoPanel);
  if (location.hash === '#requests') show(inbox);
})();
