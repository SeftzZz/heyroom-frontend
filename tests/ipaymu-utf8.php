<?php
require __DIR__.'/../app/Libraries/Ipaymu.php';
function check($v,$why){if(!$v)throw new RuntimeException($why);}
$calls=[];$scenario='unicode-success';
class Utf8Reply {function __construct(private array $data,private int $http=200){}function getStatusCode(){return $this->http;}function getBody(){return json_encode($this->data);}}
class Utf8Client {
 function post($url,$options){
  global $calls,$scenario;$body=$options['body'];$calls[]=$options;
  check($options['headers']['signature']===hash_hmac('sha256','POST:123456789:'.hash('sha256',$body).':test-only-key-not-real','test-only-key-not-real'),'Each outgoing body signed exactly');
  if($scenario==='timeout')throw new RuntimeException('timeout');
  if($scenario==='server-error')return new Utf8Reply(['Status'=>500,'Message'=>'unauthorized signature'],500);
  if($scenario==='credential')return new Utf8Reply(['Status'=>401,'Message'=>'unauthorized credential'],401);
  if($scenario==='reject')return new Utf8Reply(['Status'=>401,'Message'=>'unauthorized signature'],401);
  if(str_contains($body,'\\u00b7'))return new Utf8Reply(['Status'=>401,'Message'=>'unauthorized signature'],401);
  return new Utf8Reply(['Status'=>200,'Data'=>['SessionID'=>'test-session','Url'=>'https://sandbox.ipaymu.com/payment/test-session']]);
 }
}
function service($name){return new Utf8Client();}
$payload=['product'=>['HeyRoom · Lakeside Retreat'],'qty'=>['1'],'price'=>['820000'],'referenceId'=>'HR-ONE','notifyUrl'=>'https://heyroom.test/notify/ONE'];
$api=new App\Libraries\Ipaymu('123456789','test-only-key-not-real','sandbox');
$result=$api->request('payment',$payload);check($result['SessionID']==='test-session'&&count($calls)===2,'One UTF8 retry after explicit signature rejection');
check(str_contains($calls[0]['body'],'\\u00b7')&&str_contains($calls[1]['body'],'·'),'PHP escaped and JavaScript UTF8 variants');
check(json_decode($calls[0]['body'],true)===json_decode($calls[1]['body'],true),'Reference, amount, callback and all payload data unchanged');
check($api->failureDetails()===null,'Successful fallback clears prior failure');
foreach(['timeout','server-error','credential'] as $scenario){$calls=[];try{$api->request('payment',$payload);throw new Exception('Expected failure');}catch(RuntimeException $e){}check(count($calls)===1,'Never retry '.$scenario);}
$scenario='reject';$calls=[];try{$api->request('payment',$payload);}catch(RuntimeException $e){}check(count($calls)===2,'At most two distinct encoding attempts');
$calls=[];try{$api->request('payment',['product'=>['ASCII hotel'],'referenceId'=>'HR-ONE']);}catch(RuntimeException $e){}check(count($calls)===1,'No redundant retries for identical ASCII serialization');
$calls=[];try{$api->request('balance',['account'=>'123456789','extra'=>'·']);}catch(RuntimeException $e){}check(count($calls)===1,'No fallback outside payment creation');
echo "Passed UTF8 checkout interop: explicit-rejection-only retry, exact signatures, unchanged merchant reference/payload, two-attempt bound, and no retry for timeout/server/credential/ASCII requests.\n";
