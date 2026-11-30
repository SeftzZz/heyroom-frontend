const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {JSDOM}=require('jsdom');
const source=fs.readFileSync(path.join(__dirname,'../public/promo-popup.js'),'utf8');
const tick=()=>new Promise(resolve=>setImmediate(resolve));
async function setup(promos,seen){
 const dom=new JSDOM('<body><button id="language">EN</button><section id="promos"><div class="section-heading"></div><div id="promoCards"><article class="promo"></article></div></section></body>',{url:'https://heyroom.id/',runScripts:'outside-only'}),w=dom.window;await tick();
 let auto,clipboard='';w.setTimeout=(fn,delay)=>{if(delay===650)auto=fn;else fn();return 1;};w.requestAnimationFrame=fn=>{fn();return 1;};w.cancelAnimationFrame=()=>{};w.matchMedia=()=>({matches:false});w.HTMLElement.prototype.getBoundingClientRect=()=>({width:600});w.HTMLElement.prototype.scrollTo=function({left}){this.scrollLeft=left;};w.HTMLDialogElement.prototype.showModal=function(){this.setAttribute('open','');};w.HTMLDialogElement.prototype.close=function(){this.removeAttribute('open');this.dispatchEvent(new w.Event('close'));};w.HeyCMS={data:()=>Promise.resolve(promos)};
 Object.defineProperty(w.navigator,'clipboard',{value:{writeText:async s=>{clipboard=s;}}});if(seen)w.sessionStorage.setItem(seen,'1');w.eval(source);await tick();return {dom,w,auto:()=>auto?.(),clipboard:()=>clipboard};
}
(async()=>{
 const base={code:'OLD',active:true,title:{id:'Promo lama',en:'Legacy offer'},eyebrow:{id:'PROMO'},description:{id:'Syarat tetap'},discountType:'percentage',discountValue:10};
 let env=await setup([base]);assert.equal(env.w.document.querySelector('dialog'),null,'Legacy promos do not create a popup');env.dom.window.close();
 const popup={...base,code:'HELLO',showInPopup:true,title:{id:'<img src=x onerror=alert(1)>',en:'Hello'},backgroundImage:'https://partnership.heyroom.id/media/image.webp',backgroundColor:'#123e70',textColor:'#ffffff',sortOrder:2};
 const second={...base,code:'FIRST',showInPopup:true,sortOrder:1};env=await setup([popup,second,{...popup,code:'OFF',active:false},{...popup,code:'EXPIRED',endDate:'2000-01-01'},{...popup,code:'FUTURE',startDate:'2999-01-01'}]);
 const {w}=env,d=w.document,dialog=d.querySelector('dialog');assert(dialog);assert.equal(dialog.querySelectorAll('.promo').length,2);assert.equal(dialog.querySelector('.coupon').textContent,'FIRST');assert.equal(dialog.querySelector('img'),null,'Promo text is not interpreted as HTML');assert(dialog.querySelectorAll('.promo')[1].style.backgroundImage.includes('https://partnership.heyroom.id/media/image.webp'));
 assert.equal(w.HeyPromos.eligible([{...popup,startDate:'2026-11-30',endDate:'2026-11-30'}],new w.Date(2026,10,30)).length,1,'Date boundaries include today');
 const probe=d.createElement('article');w.HeyPromos.decorate(probe,{backgroundImage:'javascript:alert(1)'});assert.equal(probe.style.backgroundImage,'','Reject non-HTTP image');
 env.auto();assert(dialog.open,'Automatic popup opens');assert.equal(d.body.style.overflow,'hidden');assert.equal(dialog.style.getPropertyValue('--promo-card-width'),'600px','Popup follows existing promo card width');
 await dialog.querySelector('.coupon').click();await tick();assert.equal(env.clipboard(),'FIRST');assert(dialog.querySelector('[role=status]').textContent.includes('FIRST'));
 dialog.querySelector('.promo-popup-close').click();assert(!dialog.open);assert.equal(d.body.style.overflow,'');d.querySelector('.promo-popup-open').click();assert(dialog.open,'Manual reopen works');dialog.querySelector('.promo-popup-close').click();
 w.localStorage.setItem('heyroom-lang','en');d.getElementById('language').click();assert.equal(dialog.querySelector('h2').textContent,'Offers and coupons');
 const key=Object.keys(w.sessionStorage).find(k=>k.startsWith('heyroom-promo-popup:'));assert(key);const same=await setup([popup,second],key);same.auto();assert(!same.w.document.querySelector('dialog').open,'Once per session for unchanged offers');
 same.dom.window.close();env.dom.window.close();console.log('PASS promo popup opt-in, active dates, ordering, safe text/images, card width, coupon copy, close/reopen, language and once-per-session behavior');
})().catch(error=>{console.error(error);process.exitCode=1;});
