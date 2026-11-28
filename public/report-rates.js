(function(root){'use strict';
 function quote(hotel,room,start,end,breakfast=false){
  if(!hotel.reportManaged)return null;
  if(!/^20\d{2}-\d{2}-\d{2}$/.test(start)||!/^20\d{2}-\d{2}-\d{2}$/.test(end)||end<=start)return null;
  const from=new Date(start+'T00:00:00Z'),to=new Date(end+'T00:00:00Z'),lines=[];let amount=0;
  if(!Number.isFinite(+from)||!Number.isFinite(+to)||(+to-from)/86400000>366)return null;
  for(let day=from;day<to;day=new Date(+day+86400000)){
   const date=day.toISOString().slice(0,10),matches=(room.periods||[]).filter(p=>p.active&&p.from<=date&&p.to>=date);
   const special=matches.filter(p=>p.kind==='special'),regular=matches.filter(p=>p.kind==='regular'),period=(special.length?special:regular);
   if(period.length!==1)return null;const p=period[0];if(breakfast&&p.mealMode==='ro-only')return null;
   const weekend=(hotel.weekendDays||[5,6]).includes(day.getUTCDay()||7),key=(weekend?'weekend':'weekday')+(breakfast?'Rbf':'Ro'),rate=p.rates?.[key];
   if(typeof rate!=='number'||!Number.isFinite(rate)||rate<0)return null;
   lines.push({date,rate,dayType:weekend?'Weekend':'Weekday'});amount+=rate;
  }
  return lines.length?{amount,nights:lines.length,average:amount/lines.length,lines}:null;
 }
 root.ReportRates={quote};if(typeof module!=='undefined')module.exports=root.ReportRates;
})(typeof window!=='undefined'?window:globalThis);
