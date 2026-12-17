'use strict';
(() => {
  const get=selector=>document.querySelector(selector);
  const filters=get('.areas'), streetList=get('#streets'), options=get('#roads');
  const check=get('.check-house'), {street,house,address}=check.elements;
  const modalAddress=get('#lead').elements.address;
  const note=get('#entry > p');
  const defaultNote=note.textContent;
  let selected;
  function shortName(name) {
    return name.replace(/^улица | улица$/g,'').replace('бульвар ','б-р ').replace('проезд ','пр-д ');
  }
  function normalize(name) {
    return shortName(name.toLowerCase().trim().replace(/ё/g,'е').replace(/^ул(?:\.\s*|\s+)|\s+ул\.?$/g,'')).replace(/\s+/g,' ');
  }
  function findStreet() {
    return (selected?[selected]:coverageZones).find(z=>z.streets.some(n=>normalize(n)===normalize(street.value)));
  }
  coverageZones.forEach(zone=>{
    const b=document.createElement('button');
    b.type='button';
    b.dataset.zone=zone.id;
    b.textContent=zone.title;
    filters.append(b);
  });
  const atlas=coverageAtlas(get('#atlas'),choose);
  function choose(id) {
    selected=coverageZones.find(z=>z.id===id);
    const groups=selected?[selected]:coverageZones;
    filters.querySelectorAll('[data-zone]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.zone===id)));
    get('#district').textContent=selected?selected.title:'Все районы';
    get('.area-card p').textContent=selected?'Выберите улицу или введите её название ниже.':'Показаны три зоны. Выберите район или укажите улицу.';
    streetList.replaceChildren();
    options.replaceChildren();
    check.reset();
    street.setCustomValidity('');
    address.value=modalAddress.value='';
    note.textContent=defaultNote;
    for(const zone of groups) {
      for(const name of zone.streets){
        const option=document.createElement('option');
        option.value=shortName(name);
        options.append(option);
      }
      const shown=selected?zone.streets:zone.streets.slice(0,2);
      for(const name of shown) {
        const chip=document.createElement('button');
        chip.type='button';
        chip.textContent=shortName(name);
        chip.setAttribute('aria-pressed','false');
        chip.onclick=()=>{
          if(!selected) choose(zone.id);
          street.value=shortName(name);
          house.value='';
          markStreet();
          house.focus({preventScroll:true});
          if(house.getBoundingClientRect().bottom>innerHeight) check.scrollIntoView({block:'center'});
        };
        streetList.append(chip);
      }
    }
    atlas.show(id);
  }
  function markStreet() {
    const zone=findStreet();
    const full=zone?.streets.find(n=>normalize(n)===normalize(street.value));
    for(const chip of streetList.children)chip.setAttribute('aria-pressed',String(Boolean(full && chip.textContent===shortName(full))));
    atlas.highlight(full);
  }
  filters.onclick=e=>{
    const b=e.target.closest('[data-zone]');
    if(b) choose(b.dataset.zone);
  };
  street.onchange=markStreet;
  check.oninput=e=>{
    note.textContent=defaultNote;
    address.value='';
    street.setCustomValidity('');
    house.setCustomValidity('');
    if(e.target===street && !findStreet())markStreet();
  };
  function request(isCheck) {
    const zone=findStreet()||selected;
    const prefix=zone?.id==='bor'?'с. Русская Борковка':zone?'Тольятти, '+zone.title:'';
    address.value=[prefix,street.value.trim(),house.value.trim()].filter(Boolean).join(', ');
    modalAddress.value=address.value;
    openOrder('',isCheck);
    note.textContent=isCheck && findStreet()
      ? 'Улица есть в списке района. Возможность подключения конкретного дома должен подтвердить оператор.'
      : 'Уточним возможность подключения по вашему адресу вручную.';
    if(!house.value.trim()||!street.value.trim())modalAddress.focus();
  }
  check.onsubmit=e=>{
    e.preventDefault();
    if(!/[а-яёa-z]/i.test(street.value)) {
      street.setCustomValidity('Введите название улицы.');
      street.reportValidity();
      return;
    }
    request(true);
  };
  get('.manual').onclick=()=>request(false);
  get('#order').addEventListener('close',()=>{
    note.textContent=defaultNote;
    if(!get('#result').hidden) {
      address.value='';
      markStreet();
    }
  });
  const expand=get('.expand'), wrap=get('.map-panel');
  function fullscreen(on) {
    wrap.classList.toggle('expanded',on);
    for(const panel of document.querySelectorAll('header,footer,.where,.lookup,.content')) panel.inert=on;
    expand.setAttribute('aria-pressed',String(on));
    expand.title=on?'Свернуть карту':'Развернуть карту';
    expand.setAttribute('aria-label',expand.title);
  }
  expand.onclick=()=>fullscreen(!wrap.classList.contains('expanded'));
  document.addEventListener('keydown',e=>{if(e.key==='Escape')fullscreen(false)});
  const initial=location.hash.slice(1);
  choose(['all',...coverageZones.map(z=>z.id)].includes(initial)?initial:'central');
})();
