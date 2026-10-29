(function(root){
function calculate(hotel,selection,nights,breakfast,promo){
 const lines=(hotel.roomTypes||[]).filter(r=>selection[r.id]?.quantity>0).map(r=>{const s=selection[r.id];if(!Number.isInteger(s.quantity)||s.quantity>5||!Number.isInteger(s.guests)||s.guests<s.quantity||s.guests>s.quantity*r.capacity)throw Error('Invalid room capacity');return {...r,quantity:s.quantity,guests:s.guests,amount:r.price*s.quantity*nights}});
 const rooms=lines.reduce((n,r)=>n+r.quantity,0),guests=lines.reduce((n,r)=>n+r.guests,0),roomTotal=lines.reduce((n,r)=>n+r.amount,0),breakfastTotal=breakfast?guests*50000:0,subtotal=roomTotal+breakfastTotal;
 const discount=rooms&&promo&&nights>=(promo.minimumNights||1)?Math.min(subtotal,promo.discountType==='percentage'?Math.round(subtotal*promo.discountValue/100):promo.discountValue):0;
 return {lines,rooms,guests,roomTotal,breakfastTotal,subtotal,discount,total:subtotal-discount};
}
root.BookingPricing={calculate};if(typeof module!=='undefined')module.exports=root.BookingPricing;
})(typeof window!=='undefined'?window:globalThis);
