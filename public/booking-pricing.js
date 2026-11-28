(function(root){
function config(){return root.HeyCMS?.get('booking-settings',{})||{};}
function eligible(p,hotel,nights,subtotal){
 if(root.HeyCMS?.promoAllowed)return root.HeyCMS.promoAllowed(p,hotel,nights,subtotal);
 return !!p&&p.active!==false&&nights>=(p.minimumNights||1)&&subtotal>=(p.minimumSpend||0);
}
function calculate(hotel,selection,nights,breakfast,promo,checkin){
 const settings=config(),maximum=Number(settings.maximumRoomsPerType)||5;
 const lines=(hotel.roomTypes||[]).filter(r=>selection[r.id]?.quantity>0).map(r=>{
  const s=selection[r.id],limit=Math.min(maximum,Number.isFinite(r.inventory)?r.inventory:maximum);
  if(r.active===false||!Number.isInteger(s.quantity)||s.quantity<1||s.quantity>limit||!Number.isInteger(s.guests)||s.guests<s.quantity||s.guests>s.quantity*r.capacity)throw Error('Invalid room capacity');
  const end=checkin?new Date(Date.parse(checkin+'T00:00:00Z')+nights*86400000).toISOString().slice(0,10):'';
  const quote=hotel.reportManaged?root.ReportRates?.quote(hotel,r,checkin,end,breakfast):null;
  if(hotel.reportManaged&&!quote)throw Error('rate-unavailable');
  return {...r,price:quote?quote.average:r.price,nightly:quote?.lines,quantity:s.quantity,guests:s.guests,amount:quote?quote.amount*s.quantity:r.price*s.quantity*nights};
 });
 const rooms=lines.reduce((n,r)=>n+r.quantity,0),guests=lines.reduce((n,r)=>n+r.guests,0),roomTotal=lines.reduce((n,r)=>n+r.amount,0);
 const rate=settings.breakfast?.pricePerGuest??50000,multiplier=settings.breakfast?.chargeMode==='per-night'?nights:1;
 const breakfastTotal=!hotel.reportManaged&&breakfast&&settings.breakfast?.enabled!==false?guests*rate*multiplier:0,subtotal=roomTotal+breakfastTotal;
 let discount=rooms&&eligible(promo,hotel,nights,subtotal)?Math.min(subtotal,promo.discountType==='percentage'?Math.round(subtotal*promo.discountValue/100):promo.discountValue):0;
 if(promo?.maximumDiscount>0)discount=Math.min(discount,promo.maximumDiscount);
 const tax=rooms?Math.round((subtotal-discount)*(settings.taxPercentage||0)/100):0,serviceFee=rooms?settings.serviceFee||0:0;
 return {lines,rooms,guests,roomTotal,breakfastTotal,subtotal,discount,tax,serviceFee,total:subtotal-discount+tax+serviceFee};
}
root.BookingPricing={calculate,eligible,config};if(typeof module!=='undefined')module.exports=root.BookingPricing;
})(typeof window!=='undefined'?window:globalThis);

