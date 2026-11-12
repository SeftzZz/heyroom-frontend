<?php
require __DIR__.'/../app/Libraries/Ipaymu.php';
require __DIR__.'/../app/Libraries/PaymentStore.php';
require __DIR__.'/../app/Libraries/SandboxPaymentRecovery.php';
function check($value,$why){if(!$value)throw new RuntimeException($why);}
function rejects($fn,$why){try{$fn();}catch(RuntimeException $e){return;}throw new Exception($why);}
$va='123456789';$key='test-only-key-not-real';
$expected='{"product":["HeyRoom"],"qty":["1"],"price":["850000"],"returnUrl":"https://heyroom.test/payment/HR-TEST"}';
$api=new App\Libraries\Ipaymu($va,$key,'sandbox',function($url,$body,$headers)use($expected,$va,$key){
 check($body===$expected,'Must match official PHP JSON_UNESCAPED_SLASHES serialization');
 check($headers['signature']===hash_hmac('sha256','POST:'.$va.':'.hash('sha256',$expected).':'.$key,$key),'Signature must cover the literal outgoing URL bytes');return ['SessionID'=>'test','Url'=>'https://sandbox.ipaymu.com/payment/test'];
});
$api->request('payment',['product'=>['HeyRoom'],'qty'=>['1'],'price'=>['850000'],'returnUrl'=>'https://heyroom.test/payment/HR-TEST']);
$callback=['url'=>'https://heyroom.test/notify'];check($api->validCallback($callback,hash_hmac('sha256',json_encode($callback),$va)),'Callback keeps its separate slash-escaped signature format');
$dir=sys_get_temp_dir().'/heyroom-recovery-'.bin2hex(random_bytes(8));mkdir($dir);mkdir($dir.'/logs');$store=new App\Libraries\PaymentStore($dir.'/records');
$recovery=new App\Libraries\SandboxPaymentRecovery($store,$dir.'/logs',new DateTimeZone('UTC'));
$row=['bookingId'=>'HR-TEST','reference'=>'HR-ORIGINAL','mode'=>'sandbox','status'=>'creating','createdAt'=>gmdate('c')];
try{
 $store->transact('HR-TEST',function(&$r)use($row){$r=$row;});
 rejects(fn()=>$recovery->release('HR-TEST','HR-ORIGINAL'),'Unknown timeout must not be released');
 file_put_contents($dir.'/logs/log-test.log','ERROR - '.gmdate('Y-m-d H:i:s').' --> iPaymu checkout HR-TEST: ipaymu-api-401'."\n");
 rejects(fn()=>$recovery->release('HR-TEST','HR-WRONG'),'Wrong reference must not be released');
 $store->transact('HR-TEST',function(&$r){$r['sessionId']='provider-session';});
 rejects(fn()=>$recovery->release('HR-TEST','HR-ORIGINAL'),'Existing provider session must not be released');
 $store->transact('HR-TEST',function(&$r)use($row){$r=$row;$r['mode']='production';});
 rejects(fn()=>$recovery->release('HR-TEST','HR-ORIGINAL'),'Production must not be released');
 $store->transact('HR-TEST',function(&$r)use($row){$r=$row;});$recovery->release('HR-TEST','HR-ORIGINAL');
 $r=$store->transact('HR-TEST',fn(&$r)=>$r);check($r['reference']==='HR-ORIGINAL'&&App\Libraries\PaymentStore::retryableRejection($r)&&isset($r['recoveryEvidence']),'Rejection proof and original record retained');
}finally{foreach(glob($dir.'/records/*')?:[] as $p)unlink($p);foreach(glob($dir.'/logs/*')?:[] as $p)unlink($p);rmdir($dir.'/records');rmdir($dir.'/logs');rmdir($dir);}
echo "Passed checkout URL serialization, official request signature, unchanged callback signature, and evidence-gated sandbox recovery.\n";
