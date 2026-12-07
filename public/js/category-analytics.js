(function () {
  'use strict';
  const dataNode = document.getElementById('category-analytics-data');
  if (!dataNode) return;
  let data;
  try { data = JSON.parse(dataNode.textContent); } catch (_) { return; }
  const NS = 'http://www.w3.org/2000/svg';
  const colors = ['#14803d','#8ddc39','#f5b63d','#5ecbe8','#8264e6','#e0592a','#103c31','#c0a96b','#e86fa3','#4c8fcb'];
  const money = new Intl.NumberFormat('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2});
  const svg = (tag,attrs={},text) => { const node=document.createElementNS(NS,tag); for(const [key,value] of Object.entries(attrs)) node.setAttribute(key,value); if(text!==undefined) node.textContent=text; return node; };
  const empty = node => { node.replaceChildren(); const p=document.createElement('p'); p.className='cat-empty'; p.textContent='Aucune donnée à afficher.'; node.append(p); };

  function drawDonut(id,items,valueKey,centerLabel,formatter) {
    const host=document.getElementById(id); if(!host)return;
    items=items.filter(item=>Number(item[valueKey])>0); if(!items.length){empty(host);return;}
    const total=items.reduce((sum,item)=>sum+Number(item[valueKey]),0); const root=svg('svg',{viewBox:`0 0 360 ${Math.max(250,48+items.length*23)}`,'aria-hidden':'true'});
    const cx=130,cy=122,r=76,circ=2*Math.PI*r; let offset=0;
    items.forEach((item,index)=>{
      const value=Number(item[valueKey]),segment=circ*value/total;
      const circle=svg('circle',{cx,cy,r,class:'cat-donut-segment',stroke:colors[index%colors.length],
        'stroke-dasharray':`${segment} ${circ-segment}`,'stroke-dashoffset':-offset,transform:`rotate(-90 ${cx} ${cy})`,tabindex:'0'});
      const title=svg('title',{},`${item.label} : ${formatter(value)} (${(value*100/total).toFixed(1)} %)`); circle.append(title); root.append(circle); offset+=segment;
      const y=42+index*23; root.append(svg('circle',{cx:245,cy:y-4,r:5,fill:colors[index%colors.length]}));
      root.append(svg('text',{x:258,y,class:'cat-svg-label'},`${String(item.label).slice(0,18)} · ${formatter(value)}`));
    });
    root.append(svg('text',{x:cx,y:cy-2,'text-anchor':'middle',class:'cat-donut-label'},formatter(total)));
    root.append(svg('text',{x:cx,y:cy+18,'text-anchor':'middle',class:'cat-svg-label'},centerLabel));
    host.replaceChildren(root);
  }

  function drawBars(id,items,valueKey,formatter,suffix='') {
    const host=document.getElementById(id); if(!host)return;
    items=items.slice(0,12); if(!items.length){empty(host);return;}
    const max=Math.max(1,...items.map(item=>Number(item[valueKey]))),height=Math.max(150,items.length*32+28),left=155,right=90,width=650;
    const root=svg('svg',{viewBox:`0 0 ${width} ${height}`,'aria-hidden':'true'});
    [0,.25,.5,.75,1].forEach(t=>{const x=left+(width-left-right)*t;root.append(svg('line',{x1:x,x2:x,y1:12,y2:height-8,class:'cat-svg-grid'}));});
    items.forEach((item,index)=>{
      const y=18+index*32,value=Number(item[valueKey]),barW=(width-left-right)*value/max;
      const group=svg('g',{class:'cat-svg-row',tabindex:'0'}); group.append(svg('title',{},`${item.label} : ${formatter(value)}${suffix}`));
      group.append(svg('text',{x:left-10,y:y+14,'text-anchor':'end',class:'cat-svg-label'},String(item.label).slice(0,22)));
      group.append(svg('rect',{x:left,y,width:Math.max(1,barW),height:19,rx:5,class:'cat-svg-bar'}));
      group.append(svg('text',{x:left+barW+6,y:y+14,class:'cat-svg-value'},`${formatter(value)}${suffix}`));root.append(group);
    });
    host.replaceChildren(root);
  }

  drawDonut('category-distribution',data.categories,'total','Total dépensé',v=>money.format(v)+' DT');
  drawBars('category-amounts',data.categories.slice().sort((a,b)=>b.total-a.total),'total',v=>money.format(v),' DT');
  drawBars('category-ranking',data.categories.slice().sort((a,b)=>b.count-a.count),'count',v=>String(Math.round(v)),' dépense(s)');
  drawDonut('category-usage',data.usage,'total','Catégories',v=>String(Math.round(v)));
  drawBars('category-detail-evolution',data.detail,'expense_count',v=>String(Math.round(v)),' dépense(s)');
})();
