<?php
require __DIR__.'/../app/Libraries/Ipaymu.php';
require __DIR__.'/../app/Libraries/PaymentStore.php';
use App\Libraries\{Ipaymu,PaymentStore};
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
function rejects($fn){try{$fn();}catch(RuntimeException|InvalidArgumentException $e){return;}throw new Exception('Expected rejection');}
$va='123456789';$key='test-only-api-key-not-a-real-credential';
$record=['sessionId'=>'session-123','reference'=>'HR-reference','amount'=>150000,'status'=>'pending'];
$response=['TransactionId'=>1234,'SessionId'=>'session-123','ReferenceId'=>'HR-reference','Amount'=>150000,'Status'=>1];
$calls=0;
$api=new Ipaymu($va,$key,'sandbox',function($url,$body,$headers)use(&$calls,&$response,$va,$key){
 $calls++;check($url==='https://sandbox.ipaymu.com/api/v2/transaction','fixed host');
 check($headers['signature']===hash_hmac('sha256','POST:'.$va.':'.hash('sha256',$body).':'.$key,$key),'signature must cover exact outgoing bytes');
 check(json_decode($body,true)['transactionId']==='1234','transaction lookup');return $response;
});
check($api->checkoutUrl('https://sandbox.ipaymu.com/payment/abc'),'checkout host');
foreach(['https://sandbox.ipaymu.com.evil.test/payment/a','javascript:alert(1)','https://my.ipaymu.com/payment/a','https://user@sandbox.ipaymu.com/payment/a','http://sandbox.ipaymu.com/payment/a'] as $url)check(!$api->checkoutUrl($url),'reject checkout URL');
$paid=$api->verify($record,'1234');check($paid['status']==='paid','verified payment');
check($api->verify($paid,'1234')['status']==='paid','idempotent success');
$response['Status']=0;check($api->verify($paid,'1234')['status']==='paid','late pending cannot undo paid');
$response['Status']=3;$refunded=$api->verify($paid,'1234');check($refunded['status']==='refunded','verified refund');
$response['Status']=1;check($api->verify($refunded,'1234')['status']==='refunded','late success cannot undo refund');
foreach(['Amount'=>149999,'ReferenceId'=>'another-booking','SessionId'=>'another-session','TransactionId'=>5678] as $k=>$v){$old=$response[$k];$response[$k]=$v;rejects(fn()=>$api->verify($record,'1234'));$response[$k]=$old;}
$payload=['trx_id'=>1234,'status_code'=>1,'reference_id'=>'HR-reference','amount'=>'150000','url'=>'https://heyroom.id/callback','additional_info'=>[]];ksort($payload,SORT_STRING);
$sig=hash_hmac('sha256',json_encode($payload),$va);check($api->validCallback($payload,$sig),'JSON signature');
check(!$api->validCallback($payload,str_repeat('0',64)),'forged callback');$payload['amount']='1';check(!$api->validCallback($payload,$sig),'modified callback');
$form=['trx_id'=>'1234','status_code'=>'1','is_escrow'=>'0'];$normal=['additional_info'=>[],'is_escrow'=>false,'status_code'=>1,'trx_id'=>1234];check($api->validCallback($form,hash_hmac('sha256',json_encode($normal),$va),true),'form normalization');
$booking=['id'=>'HR-TEST','total'=>150000,'status'=>'confirmed'];check(PaymentStore::eligible($booking,[]),'confirmed is payable');
foreach(['pending','cancelled','pending-demo','checked-out'] as $status){$b=$booking;$b['status']=$status;check(!PaymentStore::eligible($b,[]),'unconfirmed or finished booking');}
check(!PaymentStore::eligible($booking,[['bookingId'=>'HR-TEST','status'=>'verified-manual','amount'=>100]]),'partial manual payment prevents double charge');
$pending=$booking;$pending['status']='pending';check(PaymentStore::eligible($pending,[],true),'sandbox pending eligible');check(!PaymentStore::eligible($pending,[],false),'production pending blocked');$pending['status']='cancelled';check(!PaymentStore::eligible($pending,[],true),'sandbox cancelled blocked');
$dir=sys_get_temp_dir().'/heyroom-pay-'.bin2hex(random_bytes(8));$store=new PaymentStore($dir);
try{
 $count=0;for($i=0;$i<2;$i++)$store->transact('HR-TEST',function(&$r)use(&$count){if(!$r){$r=['status'=>'creating','reference'=>'HR-ONE'];$count++;}});
 check($count===1,'duplicate submit creates one attempt');
 $store->transact('HR-TEST',function(&$r){$r['status']='paid';});
 check((new PaymentStore($dir))->transact('HR-TEST',fn(&$r)=>$r)['status']==='paid','durable status across requests');
 rejects(fn()=>$store->transact('../secret',fn(&$r)=>null));
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
$pages=json_decode(file_get_contents(__DIR__.'/../app/Data/information.json'),true,512,JSON_THROW_ON_ERROR);
foreach(['faq','refund','terms'] as $type){check(count($pages[$type]['sections'])>=5,'complete content');foreach($pages[$type]['sections'] as $section)foreach(['id','en'] as $l)check(strlen($section['body'][$l])>50,'bilingual copy');}
echo "Passed iPaymu: exact signatures, checkout hosts, callback tampering, authoritative verification, amount/session/reference mismatch, replay ordering, booking eligibility, duplicate submits, durable records and bilingual policies.\n";



$modern='https://sandbox-payment.ipaymu.com/#/bba891a9-ff87-4a23-8fdc-2ffd8b23def8';
check($api->checkoutUrl($modern),'modern sandbox checkout');
foreach(['https://sandbox-payment.ipaymu.com.evil.test/#/bba891a9-ff87-4a23-8fdc-2ffd8b23def8','https://sandbox-payment.ipaymu.com/#/bad','https://sandbox-payment.ipaymu.com/?next=evil#/bba891a9-ff87-4a23-8fdc-2ffd8b23def8'] as $url)check(!$api->checkoutUrl($url),'reject malformed modern checkout');
check(!(new \App\Libraries\Ipaymu('123456789','test-only-api-key','production'))->checkoutUrl($modern),'production rejects sandbox checkout');
