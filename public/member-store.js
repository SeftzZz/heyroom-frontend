(function(){
 let snapshot={user:null,bookings:[],applications:[],payments:[],loyalty:null,config:{allowGoogleDemo:false}},csrf='';
 async function request(action,body){
  const response=await fetch('member-api/'+action,{method:body===undefined?'GET':'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-HeyRoom-CSRF':csrf},...(body===undefined?{}:{body:JSON.stringify(body)})});
  const data=await response.json();if(!response.ok)throw Error(data.error||'service-unavailable');
  if(data.csrf)csrf=data.csrf;return data;
 }
 const refresh=async()=>{snapshot=await request('snapshot');document.dispatchEvent(new Event('heyroom:member-updated'));return snapshot;};
 const ready=refresh();
 let refreshing=false;async function poll(){if(!snapshot.user||document.hidden||refreshing)return;refreshing=true;try{await refresh()}catch{}finally{refreshing=false}}
 setInterval(poll,60000);document.addEventListener('visibilitychange',poll);
 const current=()=>snapshot.user;
 async function authenticate(action,data){await ready;await request(action,data);await refresh();return current();}
 async function logout(){await ready;await request('logout',{});for(const key of Object.keys(sessionStorage))if(key.startsWith('heyroom-booking-draft-')||key==='heyroom-property-draft-v1')sessionStorage.removeItem(key);snapshot.user=null;snapshot.bookings=[];snapshot.applications=[];snapshot.payments=[];}
 async function updateProfile(values){await ready;snapshot=await request('profile',values);return current();}
 const sorted=rows=>[...rows].sort((a,b)=>b.createdAt.localeCompare(a.createdAt));
 async function save(action,data,id){
  await ready;if(!current())throw Error('login-required');
  if(id){const existing=(action==='booking'?snapshot.bookings:snapshot.applications).find(row=>row.id===id);if(existing)return existing;}
  const result=await request(action,data);snapshot=result;
  return (action==='booking'?snapshot.bookings:snapshot.applications).find(row=>row.id===result.id);
 }
 function membership(){const loyalty=snapshot.loyalty,p=loyalty.profiles.find(p=>p.userId===current()?.id)||{points:0,nights:0},tiers=[...loyalty.tiers].sort((a,b)=>a.minimumNights-b.minimumNights);return {...p,tier:tiers.filter(t=>t.minimumNights<=p.nights).at(-1)||tiers[0]||{name:'Member',minimumNights:0,benefits:{id:[],en:[]}},next:tiers.find(t=>t.minimumNights>p.nights),config:loyalty};}
 function returnPath(raw){try{const u=new URL(raw||'member',location.href);return u.origin===location.origin&&/\/(booking|member|partners)(?:\.html)?$/.test(u.pathname)?u.pathname.split('/').pop().replace(/\.html$/,'')+u.search+u.hash:'member'}catch{return 'member'}}

 window.HeyMember={ready,current,refresh,register:data=>authenticate('register',data),login:(email,password)=>authenticate('login',{email,password}),logout,updateProfile,bookings:()=>sorted(snapshot.bookings),applications:()=>sorted(snapshot.applications),payments:()=>snapshot.payments,saveBooking:(data,id)=>save('booking',data,id),saveApplication:(data,id)=>save('application',data,id),membership,returnPath,get config(){return snapshot.config},synced:true};
})();
