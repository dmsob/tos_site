'use strict';
(() => {
  const get=selector=>document.querySelector(selector);
  const filters=get('.areas'), streetList=get('#streets');
  function shortName(name) {
    return name.replace(/^улица | улица$/g,'').replace('бульвар ','б-р ').replace('проезд ','пр-д ');
  }
  coverageZones.forEach(zone=>{
    const b=document.createElement('button');
    b.type='button';
    b.dataset.zone=zone.id;
    b.textContent=zone.title;
    filters.append(b);
  });
  const atlas=coverageAtlas(get('#atlas'),choose);
  function choose(id,street) {
    const selected=coverageZones.find(z=>z.id===id);
    const groups=selected?[selected]:coverageZones;
    filters.querySelectorAll('[data-zone]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.zone===id)));
    get('#district').textContent=selected?selected.title:'Все районы';
    streetList.replaceChildren();
    for(const zone of groups) {
      const shown=selected?zone.streets:zone.streets.slice(0,2);
      for(const name of shown) {
        const chip=document.createElement('button');
        chip.type='button';
        chip.textContent=shortName(name);
        chip.setAttribute('aria-pressed',String(street===name));
        chip.onclick=()=>{
          if(!selected) {
            choose(zone.id,name);
            return;
          }
          const active=chip.getAttribute('aria-pressed')==='true';
          for(const button of streetList.children) button.setAttribute('aria-pressed',String(button===chip && !active));
          if(active) atlas.show(zone.id);
          else atlas.highlight(name);
        };
        streetList.append(chip);
      }
    }
    atlas.show(id);
    if(street) atlas.highlight(street);
  }
  filters.onclick=e=>{
    const b=e.target.closest('[data-zone]');
    if(b) choose(b.dataset.zone);
  };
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
