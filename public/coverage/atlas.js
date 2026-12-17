'use strict';
// The local street atlas is a z13 Mercator extract in 4096 units per tile.
function coverageAtlas(el, select) {
  const origin = [5216 * 4096,2646 * 4096];
  const latLng = ([x,y]) => L.CRS.EPSG3857.pointToLatLng(L.point((origin[0]+x)/16,(origin[1]+y)/16),13);
  const map = L.map(el,{
    zoomControl:false, zoomSnap:0.25, zoomDelta:0.75, scrollWheelZoom:false,
    minZoom:9.5,maxZoom:16,maxBounds:[latLng([-7600,-11700]),latLng([44200,31800])],
    maxBoundsViscosity:1,attributionControl:false
  });
  L.control.zoom({position:'topright',zoomInTitle:'Приблизить',zoomOutTitle:'Отдалить'}).addTo(map);
  L.control.attribution({prefix:false}).addAttribution(
    '<a href="https://openfreemap.org/" target="_blank" rel="noopener">OpenFreeMap</a> · <a href="https://openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> · <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</a>'
  ).addTo(map);
  // Draw cached vector paths locally, including in the static GitHub Pages demo.
  const paths = lines => {
    const path=new Path2D();
    for(const line of lines) {
      path.moveTo(...line[0]);
      for(let i=1;i<line.length;i++) path.lineTo(...line[i]);
    }
    return path;
  };
  const land = Object.entries({
    farmland:'#e5eddc',residential:'#e7edf5',industrial:'#e1e6ee',sand:'#fff3d8',
    grass:'#d2eacb',wood:'#badfbc',water:'#98d7fb'
  }).map(([k,color])=>[color,paths((cityMap.land[k] || []).flat())]);
  const roads=Object.values(cityMap.roads).map(paths);
  const labelLevels=new Map();
  function labels(z,s) {
    if(labelLevels.has(z)) return labelLevels.get(z);
    const accepted=[],rects=[];
    const places=[
      ['Тольятти',16600,14300],['Тимофеевка',15780,4680],['Комсомольский район',23150,17650],
      ['Шлюзовой',30500,19560],['Автозаводский район',6200,9150],['Васильевка',28950,6720],
      ['Приморский',1350,12600],['Волга',18500,22000],['Зелёновка',36330,13350]
    ];
    const candidates=z<13?places.map(([n,x,y])=>[n,x,y,0,0,6]):[];
    for(const [name,x,y,angle,len,rank] of candidates.concat(cityMap.labels)) {
      const city=rank===6;
      const size=city?(name==='Тольятти'?18:13):rank>=3?13:12;
      const w=name.length*size*.58;
      if(!city && (len*s<w*.68 || (z<12 && rank<3) || (z<13 && rank<2 && !(name.startsWith('ул.') || name.endsWith('ул.'))))) continue;
      const rw=Math.abs(Math.cos(angle))*w/2+9, rh=Math.abs(Math.sin(angle))*w/2+10;
      const cx=x*s, cy=y*s;
      if(rects.some(([a,b,c,d,n])=>(Math.abs(a-cx)<rw+c && Math.abs(b-cy)<rh+d) ||
        (n===name && Math.abs(a-cx)<350 && Math.abs(b-cy)<260))) continue;
      rects.push([cx,cy,rw,rh,name]);
      accepted.push([name,cx,cy,angle,size,city]);
    }
    labelLevels.set(z,accepted);
    return accepted;
  }
  const AtlasLayer=L.GridLayer.extend({
    createTile({x,y,z}) {
      const tile=document.createElement('canvas'), ctx=tile.getContext('2d');
      const size=this.getTileSize().x, ratio=2;
      tile.width=tile.height=size*ratio;
      const s=2**(z-13)/16;
      const dx=x*size-origin[0]*s,dy=y*size-origin[1]*s;
      ctx.scale(ratio,ratio);
      ctx.fillStyle='#f3f3f1';
      ctx.fillRect(0,0,size,size);
      ctx.save();
      ctx.translate(-dx,-dy);
      ctx.scale(s,s);
      for(const [color,path] of land) {
        ctx.fillStyle=color;
        ctx.fill(path,'evenodd');
      }
      ctx.lineCap=ctx.lineJoin='round';
      const stroke=(i,px,color)=>{
        ctx.strokeStyle=color;
        ctx.lineWidth=px/s;
        ctx.stroke(roads[i]);
      };
      if(z>=14) stroke(0,z===14?1.5:3,'#fff');
      const widths=[0,2,3.2,4.6,6.1].map(n=>n*2**((z-12)*.36));
      const start=z>=12?1:2;
      for(let i=start;i<=4;i++)stroke(i,widths[i]+(i===1?1:1.7),'#cbd5df');
      for(let i=start;i<=4;i++)stroke(i,widths[i],i===4?'#fff3cd':'#fff');
      stroke(5,1.4,'#adbccd');
      ctx.setLineDash([5/s,5/s]);
      stroke(5,1.2,'#fff');
      ctx.restore();
      ctx.textAlign='center';ctx.textBaseline='middle';
      for(const [name,cx,cy,angle,font,city] of labels(z,s)) {
        if(cx<dx-150||cy<dy-150||cx>dx+size+150||cy>dy+size+150)continue;
        ctx.save();
        ctx.translate(cx-dx,cy-dy);ctx.rotate(angle);
        ctx.font=(city?'bold ':'500 ')+font+'px Arial,sans-serif';
        ctx.lineJoin='round';ctx.lineWidth=3;ctx.strokeStyle='#ffffffed';
        ctx.strokeText(name,0,0);
        ctx.fillStyle=city?'#425c78':'#485e77';ctx.fillText(name,0,0);
        ctx.restore();
      }
      return tile;
    }
  });
  new AtlasLayer({tileSize:512,noWrap:true,keepBuffer:1}).addTo(map);
  const total=L.latLngBounds([]);
  const pins=[[17950,10900],[28850,16910],[9460,3300]];
  const features=coverageZones.map((zone,i)=>{
    const outline=L.polygon(zone.outline,{weight:6,color:'white',opacity:.92,fill:false,interactive:false}).addTo(map);
    const polygon=L.polygon(zone.outline,{weight:3,color:'#0473ff',fillColor:'#14a8ff',fillOpacity:.24,smoothFactor:.4}).addTo(map);
    polygon.on('click',()=>select(zone.id));
    total.extend(outline.getBounds());
    const icon=L.divIcon({className:'area-pin',iconSize:[44,50],iconAnchor:[22,49],
      html:'<div>'+document.querySelector('.area-name svg').outerHTML+'</div><span>'+zone.title+'</span>'});
    const marker=L.marker(latLng(pins[i]),{icon,title:zone.title}).on('click',()=>select(zone.id)).addTo(map);
    return {id:zone.id,polygon,marker};
  });
  let active, trace;
  const ya=document.getElementById('ya-place');
  map.on('moveend',()=>{
    const {lat,lng}=map.getCenter();
    ya.href='https://yandex.ru/maps/?ll='+lng.toFixed(6)+'%2C'+lat.toFixed(6)+'&z='+Math.round(map.getZoom());
  });
  function fit() {
    const bounds=active?active.polygon.getBounds():total;
    const small=map.getSize().x<480;
    const pad=small?18:36;
    const overview=!active;
    map.fitBounds(bounds,{paddingTopLeft:[pad,overview?85:small?47:67],paddingBottomRight:[pad+(small?40:21),overview?55:pad],
      animate:false});
  }
  function highlight(street) {
    selectedStreet=street;
    if (trace) trace.remove();
    el.classList.toggle('has-road',Boolean(street));
    if(!street) return;
    const line=cityMap.streets[street].map(points=>points.map(latLng));
    trace=L.layerGroup([
      L.polyline(line,{weight:8,color:'white',interactive:false}),
      L.polyline(line,{weight:4,color:'#074edc',interactive:false})
    ]).addTo(map);
    const bounds=L.latLngBounds(line.flat());
    const closest=line.flat().reduce((p,q)=>q.distanceTo(bounds.getCenter())<p.distanceTo(bounds.getCenter())?q:p);
    const roadLabel=L.tooltip({permanent:true,direction:'top',offset:[0,-6],className:'road-label'})
      .setLatLng(closest).setContent(street);
    trace.addLayer(roadLabel);
    map.fitBounds(bounds,{padding:[52,55],maxZoom:15,animate:false});
  }
  function show(id) {
    highlight(null);
    active=features.find(f=>f.id===id);
    for(const feature of features) {
      feature.marker.getElement().classList.toggle('single',!!active);
      feature.polygon.setStyle({fillOpacity:feature === active ? .26 : .18});
    }
    fit();
  }
  map.setView(latLng([17000,10500]),12);
  let selectedStreet;
  const resize=new ResizeObserver(()=>{
    map.invalidateSize({animate:false});
    if(selectedStreet) highlight(selectedStreet);
    else fit();
  });
  resize.observe(el);
  document.querySelector('.recenter').onclick=fit;
  return {show,highlight};
}
