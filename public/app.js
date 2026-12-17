'use strict';
const one = (s) => document.querySelector(s);
const all = (s) => document.querySelectorAll(s);
const menu = one('.menu');
const nav = one('nav');
const payment = one('#payment');

function showMenu(open) {
  menu.setAttribute('aria-expanded',String(open));
  nav.classList.toggle('open',open);
}
menu.onclick = () => showMenu(!nav.classList.contains('open'));
document.addEventListener('click', e => {
  if (!menu.contains(e.target)) showMenu(false);
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && nav.classList.contains('open')) {
    showMenu(false);
    menu.focus();
  }
});
one('[href="#payment"]').onclick = () => payment.open = true;
if (location.hash === '#payment') payment.open = true;

for (const button of all('[data-type]')) {
  button.onclick = () => {
    all('[data-type]').forEach(b => b.setAttribute('aria-pressed',String(b === button)));
    all('[data-category]').forEach(c => c.hidden = c.dataset.category !== button.dataset.type);
  };
}

const modal = one('#order');
const form = one('#lead');
const fields = form.elements;
const submit = one('#lead button');
const result = one('#result');
const error = one('.error');
const quick = one('.quick');
let busy = false;

fields.consent.addEventListener('invalid', () => {
  fields.consent.setCustomValidity('Чтобы отправить заявку, подтвердите согласие на обработку персональных данных.');
});
fields.consent.addEventListener('change', () => fields.consent.setCustomValidity(''));

function openOrder(plan = '', check = false) {
  if (busy) return;
  result.hidden = true;
  one('#entry').hidden = false;
  one('#order-title').textContent = check ? 'Проверка адреса' : 'Заявка на подключение';
  error.textContent = '';
  fields.consent.checked = false;
  fields.consent.setCustomValidity('');
  fields.plan.value = plan;
  if (quick.elements.address.value.trim()) fields.address.value = quick.elements.address.value.trim();
  modal.showModal();
  (fields.address.value ? fields.phone : fields.address).focus();
}
all('[data-order]').forEach(b => b.onclick = () => openOrder(b.dataset.order));
quick.onsubmit = e => {
  e.preventDefault();
  openOrder('',true);
};
one('#order .close').onclick = one('#result .primary').onclick = () => { if (!busy) modal.close(); };
modal.addEventListener('click',e => {
  if(busy || e.target !== modal) return;
  const box = modal.getBoundingClientRect();
  if (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom) modal.close();
});
modal.onclose = () => {
  if (!fields.address.value || !result.hidden) return;
  quick.elements.address.value = fields.address.value;
};
form.onsubmit = async e => {
  e.preventDefault();
  if (busy) return;
  error.textContent = '';
  if (!/[а-яёa-z]/i.test(fields.address.value) || !/\d/.test(fields.address.value)) {
    error.textContent = 'Укажите улицу и номер дома.';
    fields.address.focus();
    return;
  }
  const digits = fields.phone.value.replace(/\D/g,'');
  if (!/^(?:[78])?[3489]\d{9}$/.test(digits) || /[^0-9+()\s-]/.test(fields.phone.value)) {
    error.textContent = 'Проверьте номер телефона. Например, +7 (900) 123-45-67.';
    fields.phone.focus();
    return;
  }
  busy = true;
  submit.disabled = true;
  const original = submit.innerHTML;
  submit.textContent = 'Проверяем данные…';
  const abort = new AbortController();
  const timer = setTimeout(() => abort.abort(), 16000);
  try {
    const response = await fetch(form.action, {
      method:'POST', body:new FormData(form), signal:abort.signal, headers:{'X-Form':'request'}
    });
    const data = await response.json();
    if (!response.ok || !data.ok) {
      error.textContent = data.error || 'Заявка не принята. Попробуйте ещё раз или позвоните 8 800 222-52-69.';
      return;
    }
    if (data.demo) form.dispatchEvent(new Event('demo-request'));
    one('#entry').hidden = true;
    result.hidden = false;
    one('#result h2').textContent = data.demo ? 'Демо-заявка добавлена' : 'Заявка принята';
    one('#result p').textContent = data.demo
      ? 'Заявка добавлена в список демоверсии. Данные не отправлены оператору.'
      : 'Номер заявки — ' + data.id + '. Мы проверим адрес и перезвоним вам в рабочее время.';
    one('#result h2').focus();
    form.reset();
    quick.reset();
  } catch {
    error.textContent = 'Не удалось подтвердить приём заявки. Повторите попытку или позвоните 8 800 222-52-69.';
  } finally {
    clearTimeout(timer);
    submit.disabled = false;
    submit.innerHTML = original;
    busy = false;
  }
};

one('#map-toggle').onclick = () => {
  const frame = one('.map iframe');
  frame.src = frame.dataset.src;
  frame.hidden = false;
  one('#map-toggle').hidden = true;
  frame.focus();
};
modal.addEventListener('cancel',e => { if (busy) e.preventDefault(); });
form.addEventListener('input', () => { error.textContent = ''; });
