const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),path=require('node:path');
const storage=()=>{const m=new Map();return {getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)}};
const context={window:{},location:new URL('https://heyroom.id/login'),URL,Event:class{},setInterval:()=>{},document:{addEventListener:()=>{},dispatchEvent:()=>{}},fetch:async()=>({ok:true,json:async()=>({csrf:'test',user:null,bookings:[],applications:[],payments:[],loyalty:{profiles:[],tiers:[]},config:{allowGoogleDemo:false}})})};
vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../public/member-store.js'),'utf8'),context);
const normalize=context.window.HeyMember.returnPath;
for(const [input,expected] of [
 [null,'member'],['member','member'],['member.html','member'],
 ['booking?hotel=2&checkin=2026-11-10','booking?hotel=2&checkin=2026-11-10'],
 ['booking.html?hotel=2&checkout=2026-11-12','booking?hotel=2&checkout=2026-11-12'],
 ['partners.html#apply','partners#apply'],['partners#apply','partners#apply'],
 ['https://evil.example/booking','member'],['//evil.example/booking.html','member'],
 ['javascript:alert(1)','member'],['/login','member']
]) assert.equal(normalize(input),expected);
context.window.HeyMember.ready.then(()=>console.log('Passed: clean and legacy auth return paths, query/hash preservation, external redirects rejected.'));
