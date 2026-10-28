(function(){
 const dest=document.getElementById('destination'),range=document.getElementById('dateRange'),checkin=document.getElementById('checkin'),checkout=document.getElementById('checkout');
 const language=()=>localStorage.getItem('heyroom-lang')||'id';
 const msg=(id,en)=>language()==='id'?id:en;
 const iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
 let picker=null,optionsKey='';
 window.refreshDestination=()=>{if(window.jQuery&&jQuery.fn.select2&&jQuery(dest).hasClass('select2-hidden-accessible'))jQuery(dest).trigger('change.select2')};
 window.updateDestinationOptions=(hotels)=>{const names=[...new Set(hotels.flatMap(h=>[h.city,h.province,h.name]))].sort((a,b)=>a.localeCompare(b));const key=names.join('|');if(key!==optionsKey){const selected=dest.value;dest.replaceChildren(new Option('', ''),...names.map(n=>new Option(n,n)));dest.value=selected;optionsKey=key;window.refreshDestination()}syncLanguage()};
 function syncLanguage(){document.getElementById('dateRangeLabel').textContent=msg('CHECK-IN — CHECK-OUT','CHECK-IN — CHECK-OUT');document.getElementById('dateHint').textContent=msg('Pilih tanggal check-in dan check-out.','Choose check-in and check-out dates.');range.placeholder=msg('Pilih tanggal menginap','Choose stay dates');if(picker){picker.set('locale',language()==='id'&&flatpickr.l10ns.id?flatpickr.l10ns.id:flatpickr.l10ns.default);picker.setDate([checkin.value,checkout.value].filter(Boolean),false);formatRange()}if(window.jQuery&&jQuery.fn.select2){const $d=jQuery(dest);if($d.hasClass('select2-hidden-accessible'))$d.select2('destroy');$d.select2({width:'100%',placeholder:msg('Kota, area, atau hotel','City, area, or hotel'),allowClear:true,language:{noResults:()=>msg('Destinasi tidak ditemukan','No destinations found'),searching:()=>msg('Mencari…','Searching…')}})}}
 function formatRange(){if(!picker)return;let dates=picker.selectedDates;range.value=dates.map(d=>new Intl.DateTimeFormat(language()==='id'?'id-ID':'en-US',{day:'numeric',month:'short',year:'numeric'}).format(d)).join('  —  ')}
 if(window.flatpickr){picker=flatpickr(range,{mode:'range',minDate:'today',dateFormat:'Y-m-d',disableMobile:true,defaultDate:[checkin.value,checkout.value],onChange(dates){if(dates.length===2&&iso(dates[0])===iso(dates[1])){picker.setDate([dates[0]],false);dates=picker.selectedDates}checkin.value=dates[0]?iso(dates[0]):'';checkout.value=dates[1]?iso(dates[1]):'';formatRange()}})}else{range.readOnly=false;range.placeholder=msg('Kalender tidak tersedia','Calendar unavailable')}
 document.getElementById('searchForm').addEventListener('submit',e=>{if(!checkin.value||!checkout.value){e.preventDefault();range.focus()}},true);
 document.getElementById('language').addEventListener('click',syncLanguage);
 syncLanguage();
})();
