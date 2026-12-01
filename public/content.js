(function(){
'use strict';
const modules=window.HeyContent||{},get=(key,fallback=null)=>Object.prototype.hasOwnProperty.call(modules,key)?modules[key]:fallback;
const lang=()=>localStorage.getItem('heyroom-lang')==='en'?'en':'id',localized=v=>String(typeof v==='string'?v:(v?.[lang()]??v?.id??'')).replaceAll('hey!Room','Hey!Room');
const settings=get('site-settings',{});
if(!localStorage.getItem('heyroom-lang')&&settings.defaultLanguage)localStorage.setItem('heyroom-lang',settings.defaultLanguage);
if(!localStorage.getItem('heyroom-theme')&&settings.theme)localStorage.setItem('heyroom-theme',settings.theme);
function cleanHref(value){
 try{const u=new URL(String(value),location.href);if(!['http:','https:','mailto:','tel:'].includes(u.protocol))return '#';
 if(u.origin===location.origin){u.pathname=u.pathname.replace(/\/(booking|login|register|member|partners)\.html$/,'/$1').replace(/\/index\.html$/,'/');return u.href;}
 return u.href;}catch{return '#';}
}
function limit(h,r,start,end){
 if(h.active===false||r.active===false)return 0;
 if(h.reportManaged&&start&&end&&!window.ReportRates?.quote(h,r,start,end))return 0;
 const s=get('booking-settings',{});let max=Math.min(Number(s.maximumRoomsPerType)||5,Number.isFinite(r.inventory)?r.inventory:0);
 for(const row of get('availability',[])){
  if(String(row.hotelId)!==String(h.id)||String(row.roomTypeId)!==String(r.id))continue;
  if(start&&end&&start<row.to&&end>row.from)max=Math.min(max,row.blocked?0:Number(row.availableRooms)||0);
 }
 return Math.max(0,Math.floor(max));
}
function promoAllowed(p,hotel,nights,subtotal){
 const today=new Date(),date=[today.getFullYear(),String(today.getMonth()+1).padStart(2,'0'),String(today.getDate()).padStart(2,'0')].join('-');
 return !!p?.active&&['fixed','percentage'].includes(p.discountType)&&p.discountValue>0&&
 (p.discountType!=='percentage'||p.discountValue<=100)&&nights>=(p.minimumNights||1)&&
 subtotal>=(p.minimumSpend||0)&&(!p.startDate||date>=p.startDate)&&(!p.endDate||date<=p.endDate)&&
 (!p.hotelIds?.length||p.hotelIds.map(String).includes(String(hotel?.id)));
}
function safeHTML(value){
 const template=document.createElement('template');template.innerHTML=String(value??'').replaceAll('hey!Room','Hey!Room');
 const allowed=new Set(['BR','EM','STRONG','B','SPAN','P','UL','OL','LI']);
 for(const node of [...template.content.querySelectorAll('*')]){
  if(!allowed.has(node.tagName)){node.replaceWith(document.createTextNode(node.textContent));continue;}
  for(const attribute of [...node.attributes])node.removeAttribute(attribute.name);
 }return template.innerHTML;
}
const copy=(scope,fallback)=>{const data=get('translations',{})[scope];if(!data)return fallback;return Object.fromEntries(['id','en'].map(l=>[l,{...(fallback[l]||{}),...(data[l]||{})}]));};
const textKey=(scope,key,a,b,l)=>{const row=get('translations',{}).controls?.[scope]?.find(r=>r.key===key);return row?.[l]??(l==='id'?a:b);};
const data=key=>Object.prototype.hasOwnProperty.call(modules,key)?Promise.resolve(modules[key]):fetch('data/'+encodeURIComponent(key)+'.json',{cache:'no-store'}).then(r=>{if(!r.ok)throw Error('content-unavailable');return r.json()});
window.HeyCMS={data,get,copy,textKey,cleanHref,limit,promoAllowed,safeHTML,available:(h,a,b)=>h.reportManaged||h.roomTypes?.some(r=>limit(h,r,a,b)>0)};
function html(node,value){const safe=safeHTML(value);if(node&&node.innerHTML!==safe)node.innerHTML=safe;}
function text(node,value){if(node&&node.textContent!==String(value??''))node.textContent=String(value??'');}
function meta(name,value,property=false){if(!value)return;let node=document.head.querySelector('meta['+(property?'property':'name')+'="'+name+'"]');if(!node){node=document.createElement('meta');node.setAttribute(property?'property':'name',name);document.head.append(node);}if(node.content!==value)node.content=value;}
let navStamp='',footerStamp='';
function apply(){
 const s={...get('site-settings',{}),contact:get('contact-content')?.active===true?get('contact-content'):get('site-settings',{}).contact},navigation=get('navigation'),pages=get('pages',{}),home=document.getElementById('searchForm');
 for(const img of document.querySelectorAll('.brand img')){if(s.brand?.logo){const logo=new URL(s.brand.logo,window.HeyBaseUrl||location.origin+'/');if(logo.pathname.endsWith('/assets/heyroom-logo.png'))logo.searchParams.set('v','logo-20261201');const src=logo.href;if(img.src!==src)img.src=src;}if(s.brand?.name)img.alt=localized(s.brand.name);}
 if(s.brand?.primaryColor&&/^#[a-f0-9]{6}$/i.test(s.brand.primaryColor)){
  document.documentElement.style.setProperty('--navy',s.brand.primaryColor);
  document.documentElement.style.setProperty('--primary',s.brand.primaryColor);
  document.documentElement.style.setProperty('--green',s.brand.primaryColor);
 }
 if(s.brand?.accentColor&&/^#[a-f0-9]{6}$/i.test(s.brand.accentColor)){
  document.documentElement.style.setProperty('--gold',s.brand.accentColor);
  document.documentElement.style.setProperty('--accent',s.brand.accentColor);
 }
 if(s.brand?.favicon){let icon=document.querySelector('link[rel="icon"]');if(!icon){icon=document.createElement('link');icon.rel='icon';document.head.append(icon);}icon.href=cleanHref(s.brand.favicon);}
 if(home&&s.seo?.title)document.title=localized(s.seo.title);
 if(s.seo?.description)meta('description',localized(s.seo.description));
 if(home&&s.seo?.robots)meta('robots',s.seo.robots);
 if(s.seo?.ogImage)meta('og:image',cleanHref(s.seo.ogImage),true);
 const nav=document.getElementById('nav'),stamp=JSON.stringify([navigation,lang()]);
 if(nav&&navigation&&navStamp!==stamp){
  nav.replaceChildren(...navigation.header.filter(n=>n.active!==false).map(n=>{const a=document.createElement('a');a.textContent=localized(n.label);a.href=cleanHref(n.href);return a;}));navStamp=stamp;
 }
 const footer=document.querySelector('.footer-grid');
 if(footer&&navigation&&footerStamp!==stamp){
  footer.querySelectorAll('[data-cms-footer]').forEach(n=>n.remove());
  const old=[...footer.children];if(old[1])old[1].hidden=true;if(old[2])old[2].hidden=true;
  navigation.footer.forEach(group=>{const column=document.createElement('div');column.dataset.cmsFooter='true';const title=document.createElement('strong');title.textContent=localized(group.title);column.append(title);group.links.filter(n=>n.active!==false).forEach(n=>{const a=document.createElement('a');a.textContent=localized(n.label);a.href=cleanHref(n.href);column.append(a);});footer.insertBefore(column,footer.lastElementChild);});footerStamp=stamp;
 }
 html(document.querySelector('[data-i18n="footerDesc"]'),s.footer?.tagline?localized(s.footer.tagline):document.querySelector('[data-i18n="footerDesc"]')?.innerHTML);
 if(s.notice)text(document.querySelector('[data-i18n="demo"]'),localized(s.notice));
 if(s.footer?.copyright)text(document.querySelector('.footer-bottom > span:first-child'),s.footer.copyright);
 const copyNetwork=get('translations',{}).hotelNetwork;
 if(copyNetwork){for(const [key,id] of Object.entries({eyebrow:'hotelPartnersEye',title:'hotelPartnersTitle',description:'hotelPartnersDescription',note:'hotelPartnersNote'})){if(copyNetwork[key])text(document.getElementById(id),localized(copyNetwork[key]));}}
 if(home&&s.visuals?.businessIllustration){const art=document.querySelector('.partnership-art');const src=cleanHref(s.visuals.businessIllustration);if(art&&art.dataset.cmsArt!==src){const img=document.createElement('img');img.src=src;img.alt='';img.style.width='100%';art.replaceChildren(img);art.dataset.cmsArt=src;}}
 if(home&&pages.home){
  const main=document.getElementById('top'),nodes=[];
  for(const section of pages.home.sections||[]){
   const node=document.getElementById(section.id)||document.querySelector('.'+section.id);if(!node||node.parentElement!==main)continue;
   if(section.active===false)node.style.setProperty('display','none','important');else if(node.style.getPropertyPriority('display')==='important')node.style.removeProperty('display');nodes.push(node);
  }
  const current=[...(main?.children||[])].filter(n=>nodes.includes(n));
  if(current.some((n,i)=>n!==nodes[i]))nodes.forEach(n=>main.append(n));
  if(pages.home.aboutImage){const node=document.querySelector('.about-image');if(node)node.style.backgroundImage='url("'+cleanHref(pages.home.aboutImage).replace(/"/g,'%22')+'")';}
 }
 const legal=document.querySelector('[data-cms-legal]');if(legal)html(legal,localized(pages.legal?.[legal.dataset.cmsLegal]||''));
 const info=document.querySelector('.footer-grid > div:first-child');
 if(info){
  let contact=info.querySelector('[data-cms-contact]');if(!contact){contact=document.createElement('div');contact.dataset.cmsContact='true';info.append(contact);}
  const values=[s.contact?.address,s.contact?.postalCode,s.contact?.email,s.contact?.phone].filter(Boolean),signature=JSON.stringify([values,s.socials,s.contact?.whatsapp,s.contact?.mapsUrl,lang()]);
  if(contact.dataset.signature!==signature){
   contact.replaceChildren();values.forEach(v=>{const p=document.createElement('p');p.textContent=v;contact.append(p);});
   for(const [label,url] of Object.entries({...s.socials,...(s.contact?.mapsUrl?{Maps:s.contact.mapsUrl}:{}),...(s.contact?.whatsapp?{WhatsApp:'https://wa.me/'+s.contact.whatsapp.replace(/\D/g,'')}:{} )})){if(!url)continue;const a=document.createElement('a');a.textContent=label;a.href=cleanHref(url);a.rel='noopener';contact.append(a);}
   for(const [key,title] of Object.entries(lang()==='id'?{privacy:'Privasi',terms:'Syarat dan ketentuan',cancellation:'Pembatalan'}:{privacy:'Privacy',terms:'Terms',cancellation:'Cancellation'})){if(!(key==='terms'&&get('terms-content')?.active===true)&&localized(pages.legal?.[key])){const a=document.createElement('a');a.href=key;a.textContent=title;contact.append(a);}}
   contact.dataset.signature=signature;
  }
 }
 const information=document.querySelector('[data-information-page]');
 if(information){
  information.querySelectorAll('[data-page-lang]').forEach(node=>node.hidden=node.dataset.pageLang!==lang());
  const module=get(information.dataset.informationPage+'-content');
  if(module?.title)document.title=localized(module.title)+' · HeyRoom';
  if(module?.intro)meta('description',localized(module.intro));
  text(document.querySelector('[data-copy="home"]'),lang()==='id'?'Beranda':'Home');
 }
 const footerNode=document.querySelector('footer');
 if(footerNode){
  let links=footerNode.querySelector('[data-information-links]');
  const entries=[['faq','FAQ'],['refund-policy',lang()==='id'?'Kebijakan Pengembalian Dana':'Refund Policy'],['terms',lang()==='id'?'Syarat dan Ketentuan':'Terms & Conditions'],...(get('contact-content')?.active===true?[['contact',lang()==='id'?'Hubungi Kami':'Contact Us']]:[])];
  const key=JSON.stringify(entries);
  if(entries.length&&!links){links=document.createElement('nav');links.dataset.informationLinks='true';links.className='information-links';links.setAttribute('aria-label','HeyRoom');footerNode.append(links);}
  if(links&&links.dataset.signature!==key){links.replaceChildren(...entries.map(([path,label])=>{const a=document.createElement('a');a.href='/'+path;a.textContent=label;return a;}));links.dataset.signature=key;}
 }
 document.querySelectorAll('.promo[data-code-theme]').forEach(node=>{const p=get('promos',[]).find(p=>p.code===node.dataset.codeTheme);if(p){if(/^#[a-f0-9]{6}$/i.test(p.backgroundColor||''))node.style.background=p.backgroundColor;if(/^#[a-f0-9]{6}$/i.test(p.textColor||''))node.style.color=p.textColor;window.HeyPromos?.decorate(node,p);}});
}
window.HeyCMS.apply=apply;
document.addEventListener('DOMContentLoaded',()=>{
 if(document.querySelector('[data-cms-legal],[data-information-page]')){
  const language=document.getElementById('language'),theme=document.getElementById('theme');
  document.documentElement.lang=lang();document.body.classList.toggle('dark',localStorage.getItem('heyroom-theme')==='dark');
  if(language){language.textContent=lang()==='id'?'EN':'ID';language.onclick=()=>{localStorage.setItem('heyroom-lang',lang()==='id'?'en':'id');language.textContent=lang()==='id'?'EN':'ID';document.documentElement.lang=lang();apply();};}
  if(theme)theme.onclick=()=>{document.body.classList.toggle('dark');localStorage.setItem('heyroom-theme',document.body.classList.contains('dark')?'dark':'light');};
 }
 apply();document.getElementById('language')?.addEventListener('click',()=>setTimeout(apply,0));
 let scheduled=false;new MutationObserver(()=>{if(!scheduled){scheduled=true;requestAnimationFrame(()=>{scheduled=false;apply()});}}).observe(document.body,{childList:true,subtree:true});
});
})();





