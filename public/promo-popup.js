(function(){
'use strict';
const copy=v=>String(typeof v==='string'?v:(v?.[language()]??v?.id??'')).replaceAll('hey!Room','Hey!Room');
const language=()=>localStorage.getItem('heyroom-lang')==='en'?'en':'id';
const t=(id,en)=>language()==='id'?id:en;
function eligible(rows,now=new Date()){
 const today=[now.getFullYear(),String(now.getMonth()+1).padStart(2,'0'),String(now.getDate()).padStart(2,'0')].join('-');
 return (Array.isArray(rows)?rows:[]).filter(p=>p&&p.active!==false&&(!p.startDate||today>=p.startDate)&&(!p.endDate||today<=p.endDate)).sort((a,b)=>(Number(a.sortOrder)||0)-(Number(b.sortOrder)||0));
}
function decorate(node,p){
 if(/^#[a-f0-9]{6}$/i.test(p.backgroundColor||''))node.style.backgroundColor=p.backgroundColor;
 if(/^#[a-f0-9]{6}$/i.test(p.textColor||''))node.style.color=p.textColor;
 let image='';try{if(p.backgroundImage){const u=new URL(p.backgroundImage,location.href);if(['http:','https:'].includes(u.protocol))image='linear-gradient(90deg,rgba(0,0,0,.65),rgba(0,0,0,.3)),url('+JSON.stringify(u.href)+')';}}catch{}
 node.style.backgroundImage=image;node.classList.toggle('has-promo-background',!!image);
}
window.HeyPromos={eligible,decorate};
function start(){
 const section=document.getElementById('promos'),grid=document.getElementById('promoCards');if(!section||!grid||!window.HeyCMS)return;
 HeyCMS.data('promos').then(rows=>{
  const promos=eligible(rows).filter(p=>p.showInPopup===true);if(!promos.length||typeof HTMLDialogElement==='undefined')return;
  const make=(tag,cls,text)=>{const node=document.createElement(tag);if(cls)node.className=cls;if(text!==undefined)node.textContent=text;return node;};
  const dialog=make('dialog','promo-popup');dialog.setAttribute('aria-labelledby','promoPopupTitle');
  const panel=make('div','promo-popup-panel'),header=make('div','promo-popup-heading'),title=make('h2','',''),close=make('button','promo-popup-close','×');title.id='promoPopupTitle';close.type='button';close.autofocus=true;header.append(title,close);
  const track=make('div','promo-popup-track'),controls=make('div','promo-popup-controls'),previous=make('button','','←'),next=make('button','','→'),dots=make('div','promo-popup-dots'),status=make('p','promo-popup-status');status.setAttribute('role','status');status.setAttribute('aria-live','polite');previous.type=next.type='button';controls.append(previous,dots,next);panel.append(header,track,controls,status);dialog.append(panel);document.body.append(dialog);
  const opener=make('button','promo-popup-open');opener.type='button';opener.hidden=true;section.querySelector('.section-heading')?.append(opener);
  let index=0,returnFocus=null,oldOverflow='',scrollFrame=0;
  function update(){index=Math.max(0,Math.min(promos.length-1,index));[...dots.children].forEach((dot,i)=>dot.setAttribute('aria-current',String(i===index)));previous.disabled=index===0;next.disabled=index===promos.length-1;}
  function move(i){index=Math.max(0,Math.min(promos.length-1,i));track.scrollTo({left:index*track.clientWidth,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});update();}
  function render(){
   title.textContent=t('Promo dan kupon','Offers and coupons');close.setAttribute('aria-label',t('Tutup promo','Close offers'));opener.textContent=t('Lihat popup promo','View offer popup');previous.setAttribute('aria-label',t('Promo sebelumnya','Previous offer'));next.setAttribute('aria-label',t('Promo berikutnya','Next offer'));track.setAttribute('aria-label',t('Geser untuk melihat promo','Swipe to browse offers'));track.setAttribute('role','region');
   track.replaceChildren();dots.replaceChildren();promos.forEach((p,i)=>{const card=make('article','promo'),eye=make('small','',copy(p.eyebrow)),heading=make('h3','',copy(p.title)),description=make('p','',copy(p.description)),coupon=make('button','coupon',String(p.code));coupon.type='button';card.setAttribute('aria-label',(i+1)+' / '+promos.length);card.append(eye,heading,description,coupon);decorate(card,p);track.append(card);coupon.onclick=async()=>{try{await navigator.clipboard.writeText(String(p.code));status.textContent=t('Kode berhasil disalin: ','Code copied: ')+p.code;}catch{status.textContent=t('Salin kode ini: ','Copy this code: ')+p.code;}};const dot=make('button','','');dot.type='button';dot.setAttribute('aria-label',t('Tampilkan promo ','Show offer ')+(i+1));dot.onclick=()=>move(i);dots.append(dot);});controls.hidden=promos.length<2;status.textContent='';update();
  }
  function resize(){const first=grid.querySelector('.promo'),width=first?.getBoundingClientRect().width||520;dialog.style.setProperty('--promo-card-width',Math.max(230,width)+'px');if(dialog.open)track.scrollTo({left:index*track.clientWidth,behavior:'auto'});}
  function open(){if(dialog.open)return;render();resize();returnFocus=document.activeElement;oldOverflow=document.body.style.overflow;dialog.showModal();document.body.style.overflow='hidden';index=0;track.scrollLeft=0;update();}
  close.onclick=()=>dialog.close();opener.onclick=open;dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});dialog.addEventListener('close',()=>{document.body.style.overflow=oldOverflow;if(returnFocus?.isConnected)returnFocus.focus();});
  previous.onclick=()=>move(index-1);next.onclick=()=>move(index+1);dialog.addEventListener('keydown',event=>{if(event.key==='ArrowLeft'||event.key==='ArrowRight'){event.preventDefault();move(index+(event.key==='ArrowRight'?1:-1));}});
  track.addEventListener('scroll',()=>{cancelAnimationFrame(scrollFrame);scrollFrame=requestAnimationFrame(()=>{index=Math.round(track.scrollLeft/Math.max(1,track.clientWidth));update();});},{passive:true});window.addEventListener('resize',resize);document.getElementById('language')?.addEventListener('click',()=>setTimeout(()=>{render();resize();},0));
  render();opener.hidden=false;const seen='heyroom-promo-popup:'+JSON.stringify(promos.map(p=>[p.code,p.startDate,p.endDate,p.backgroundImage]));let shown=false;try{shown=sessionStorage.getItem(seen)==='1';}catch{}
  if(!shown)setTimeout(()=>{if(document.querySelector('dialog[open]')||section.hidden||getComputedStyle(section).display==='none')return;open();try{sessionStorage.setItem(seen,'1');}catch{}},650);
 }).catch(()=>{});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
