<?php
require __DIR__.'/../app/Libraries/Ipaymu.php';
function env($key,$fallback=null){return $key==='ipaymu.enabled'?true:$fallback;}
function check($v,$why){if(!$v)throw new RuntimeException($why);}
$va='123456789';$key='test-only-key-not-real';$calls=0;
$api=new App\Libraries\Ipaymu($va,$key,'sandbox',function($url,$body,$headers)use($va,$key,&$calls){
 $calls++;check($url==='https://sandbox.ipaymu.com/api/v2/balance','Must only request read-only balance endpoint');
 check(json_decode($body,true)===['account'=>$va],'Correct account request');
 check($headers['signature']===hash_hmac('sha256','POST:'.$va.':'.hash('sha256',$body).':'.$key,$key),'Exact outgoing body signature');
 return ['Va'=>$va,'MerchantBalance'=>'12345','MemberBalance'=>'0'];
});
ob_start();$result=$api->checkAuthentication();$output=ob_get_clean();check($result===null&&$output==='','No credentials or balance returned/printed');check($calls===1,'One read-only request');
$api=new App\Libraries\Ipaymu($va,$key,'sandbox',fn()=>['Va'=>'different']);
try{$api->checkAuthentication();throw new Exception('Wrong merchant accepted');}catch(RuntimeException $e){check($e->getMessage()==='ipaymu-account-mismatch','Wrong merchant rejected');}
$api=new App\Libraries\Ipaymu($va,$key,'sandbox',function(){throw new RuntimeException('ipaymu-api-401');});
try{$api->checkAuthentication();throw new Exception('Unauthorized accepted');}catch(RuntimeException $e){check($e->getMessage()==='ipaymu-api-401','401 surfaced safely');}
echo "Passed read-only iPaymu authentication: balance endpoint, exact signature, merchant binding, 401 and output redaction.\n";
