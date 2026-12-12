<?php
namespace CodeIgniter\Exceptions {class PageNotFoundException extends \RuntimeException {public static function forPageNotFound(){return new self();}}}
namespace App\Controllers {class BaseController {public $request;public $response;}}
namespace {
define('ENVIRONMENT','testing');define('WRITEPATH',sys_get_temp_dir().'/heyroom-doku-'.bin2hex(random_bytes(8)).'/');
$settings=['payments.provider'=>'doku','doku.enabled'=>true,'doku.clientId'=>'BRN-TEST-123456','doku.secretKey'=>'fixture-secret-not-real-123','doku.mode'=>'sandbox','ipaymu.enabled'=>true,'ipaymu.mode'=>'sandbox','ipaymu.va'=>'123456789','ipaymu.apiKey'=>'fixture-old-provider-key'];
function env($key,$default=null){return $GLOBALS['settings'][$key]??$default;}
function config($name){return match($name){'App'=>(object)['baseURL'=>'https://heyroom.test/'],'MemberSync'=>(object)['sharedKey'=>str_repeat('a',64)],'PublishedContent'=>(object)['baseURL'=>'https://dashboard.test/'],default=>(object)[]};}
function base_url($path=''){return 'https://heyroom.test/'.$path;}
function log_message(...$args){}
class Session {public $data=['member_token'=>'fixture-token','payment_csrf'=>'fixture-csrf'];function get($key){return $this->data[$key]??null;}function set($key,$value){$this->data[$key]=$value;}function setFlashdata($key,$value){$this->set($key,$value);}function getFlashdata($key){return $this->get($key);}}
$session=new Session();function session(){return $GLOBALS['session'];}
class Response {public $status=200,$headers=[],$json,$body;function setStatusCode($s){$this->status=$s;return $this;}function setHeader($k,$v){$this->headers[$k]=$v;return $this;}function setJSON($v){$this->json=$v;return $this;}function setBody($v){$this->body=$v;return $this;}function to($url,$status=302){$this->headers['Location']=$url;$this->status=$status;return $this;}function getStatusCode(){return $this->status;}function getBody(){return $this->body??json_encode($this->json);}}
function redirect(){return new Response();}
class Request {public $post=['payment_csrf'=>'fixture-csrf','consent'=>'yes'],$headers=['Origin'=>'https://heyroom.test'],$body='';function getPost($key){return $this->post[$key]??null;}function getHeaderLine($key){return $this->headers[$key]??'';}function getBody(){return $this->body;}}
$booking=['id'=>'HR-DOKU','userId'=>'member-a','total'=>150000,'hotelName'=>'Fixture Hotel','status'=>'pending','checkin'=>'2026-12-10','checkout'=>'2026-12-11','contact'=>['name'=>'Fixture','email'=>'fixture@example.test','phone'=>'6280000000']];
$snapshot=['user'=>['id'=>'member-a','name'=>'Fixture','email'=>'fixture@example.test','phone'=>'6280000000'],'bookings'=>[$booking],'payments'=>[]];
$calls=0;$statusCalls=0;$transportMode='ok';$lastPayload=[];$lastHeaders=[];
class Transport {
 function post($url,$options){$r=new Response();if(str_starts_with($url,'https://dashboard.test/')){$r->json=$GLOBALS['snapshot'];return $r;}throw new \RuntimeException('Unexpected post');}
 function request($method,$url,$options){
  global $calls,$statusCalls,$transportMode,$lastPayload,$lastHeaders;
  $r=new Response();$lastHeaders=$options['headers'];
  if($method==='POST'){
   $calls++;$lastPayload=json_decode($options['body'],true);
   if($transportMode==='timeout')throw new \RuntimeException('fixture-timeout');
   $r->json=['response'=>['order'=>$lastPayload['order']+['session_id'=>'fixture-session'],'payment'=>['url'=>$transportMode==='evil-url'?'https://evil.test/pay':'https://sandbox.doku.com/checkout-link-v2/fixture-token','expired_date'=>'20261210235959','payment_method_types'=>['VIRTUAL_ACCOUNT_DOKU','CREDIT_CARD','CREDIT_CARD','<invalid>']]]];
  }else{
   $statusCalls++;$reference=basename($url);$record=null;foreach((new \App\Libraries\PaymentStore())->all() as $x)if($x['reference']===$reference)$record=$x;
   $r->json=event($record,'SUCCESS');
  }
  return $r;
 }
}
function service($name){return new Transport();}
// MemberSnapshot uses the private backend endpoint and shared key.
function memberConfig($name){return null;}
foreach(['Ipaymu','PaymentStore','MemberSnapshot'] as $file)require __DIR__.'/../app/Libraries/'.$file.'.php';
require __DIR__.'/../app/Controllers/Payments.php';
function controller(){ $c=new \App\Controllers\Payments();$c->request=new Request();$c->response=new Response();return $c;}
function check($ok,$why){if(!$ok)throw new \RuntimeException($why);}
function row($id='HR-DOKU'){return (new \App\Libraries\PaymentStore())->transact($id,static fn(&$r)=>$r);}
function event($r,$status='SUCCESS'){return ['order'=>['invoice_number'=>$r['reference'],'amount'=>$r['amount'],'currency'=>'IDR'],'transaction'=>['status'=>$status,'original_request_id'=>$r['requestId']]];}
function notification($r,$payload=null){
 $c=controller();$c->request->body=json_encode($payload??event($r),JSON_UNESCAPED_SLASHES);
 $time='2026-12-01T00:00:00Z';$id='fixture-notification';$api=\App\Libraries\Doku::configured();
 $c->request->headers=['Client-Id'=>$api->clientId(),'Request-Id'=>$id,'Request-Timestamp'=>$time,'Signature'=>$api->signature('/doku/notify',$id,$time,$c->request->body)];return $c;
}
try{
 $api=\App\Libraries\Doku::configured();
 $body='{"amount":150000}';$id='request-1';$time='2026-12-01T00:00:00Z';
 $raw="Client-Id:BRN-TEST-123456\nRequest-Id:request-1\nRequest-Timestamp:2026-12-01T00:00:00Z\nRequest-Target:/checkout/v1/payment\nDigest:".base64_encode(hash('sha256',$body,true));
 check($api->signature('/checkout/v1/payment',$id,$time,$body)==='HMACSHA256='.base64_encode(hash_hmac('sha256',$raw,$settings['doku.secretKey'],true)),'Known HMAC request vector');
 $get="Client-Id:BRN-TEST-123456\nRequest-Id:request-1\nRequest-Timestamp:2026-12-01T00:00:00Z\nRequest-Target:/orders/v1/status/TEST";
 check($api->signature('/orders/v1/status/TEST',$id,$time,null)==='HMACSHA256='.base64_encode(hash_hmac('sha256',$get,$settings['doku.secretKey'],true)),'GET has no Digest');
 foreach(['https://evil.test/checkout-link-v2/x','https://user@sandbox.doku.com/checkout-link-v2/x','https://sandbox.doku.com.evil.test/checkout-link-v2/x','http://sandbox.doku.com/checkout-link-v2/x','https://sandbox.doku.com/checkout-link-v2/x?redirect=evil'] as $url)check(!$api->checkoutUrl($url),'Reject untrusted checkout URL');
 check(\App\Libraries\Doku::money('150000.00')===150000&&\App\Libraries\Doku::money('1e5')===null,'Strict IDR money');
 if(in_array('--sql',$argv??[],true)){
  require_once __DIR__.'/../app/Libraries/Runtime/Store.php';
  $dsn=getenv('RUNTIME_TEST_FRONTEND_DSN');
  $db=new \PDO($dsn?:'sqlite::memory:',getenv('RUNTIME_TEST_USER')?:null,getenv('RUNTIME_TEST_PASSWORD')?:null);
  if($dsn){$database=$db->query('SELECT DATABASE()')->fetchColumn();check(is_string($database)&&preg_match('/^heyroom_test_[a-z0-9_]+$/D',$database),'Disposable SQL target only');check($db->query('SHOW TABLES')->fetchColumn()===false,'SQL target must be empty');}
  \App\Libraries\Runtime\Schema::create($db,'frontend');
  $runtime=new \App\Libraries\Runtime\Store($db,'frontend');
  require_once __DIR__.'/../app/Libraries/RuntimeStorage.php';
  (new \ReflectionProperty(\App\Libraries\RuntimeStorage::class,'store'))->setValue(null,$runtime);$settings['heyroom.storage']='mysql';
 }
 $c=controller();$c->request->post['payment_csrf']='wrong';check($c->start('HR-DOKU')->status===403&&$calls===0,'CSRF before payment');
 $c=controller();$c->request->headers['Origin']='https://evil.test';check($c->start('HR-DOKU')->status===403,'Origin check');
 $snapshot['user']['id']='other';controller()->start('HR-DOKU');check($calls===0,'Ownership');$snapshot['user']['id']='member-a';
 $c=controller();$c->request->post['consent']='no';$c->start('HR-DOKU');check($calls===0,'Consent');
 $res=controller()->start('HR-DOKU');check($res->status===303&&($res->headers['Location']??'')==='https://heyroom.test/payment/HR-DOKU','Return to booking to show API payment methods');
 check($lastPayload['order']['amount']===150000&&$lastPayload['additional_info']['override_notification_url']==='https://heyroom.test/doku/notify','Authoritative amount and callback');
 controller()->start('HR-DOKU');check($calls===1,'Repeated start reuses attempt');
 $r=row();check($r['status']==='pending','Redirect never marks paid');
 check($r['paymentMethods']===['VIRTUAL_ACCOUNT_DOKU','CREDIT_CARD'],'Persist unique validated API payment methods');
 $c=notification($r);$c->request->headers['Signature']='HMACSHA256=forged';check($c->dokuNotify()->status===401&&row()['status']==='pending','Forged callback rejected');
 $c=notification($r);$c->request->body.=' ';check($c->dokuNotify()->status===401,'Exact raw bytes');
 $data=event($r);$data['order']['amount']=149999;check(notification($r,$data)->dokuNotify()->status===503&&row()['status']==='pending','Amount mismatch');
 $data=event($r);$data['order']['currency']='USD';check(notification($r,$data)->dokuNotify()->status===503,'Currency mismatch');
 $data=event($r);$data['transaction']['original_request_id']='another';check(notification($r,$data)->dokuNotify()->status===503,'Original request mismatch');
 check(notification($r,event($r,'FAILED'))->dokuNotify()->status===200&&row()['status']==='pending','Checkout FAILED remains payable');
 check(notification($r)->dokuNotify()->status===200&&row()['status']==='paid','Authentic successful notification durable');
 $at=row()['verifiedAt'];check(notification($r)->dokuNotify()->status===200&&row()['verifiedAt']===$at&&$calls===1,'Idempotent replay');
 notification($r,event($r,'EXPIRED'))->dokuNotify();check(row()['status']==='paid','Delayed expiry never undoes paid');
 controller()->start('HR-DOKU');check($calls===1,'Paid never creates another checkout');
 $snapshot['bookings'][0]['id']='HR-TIMEOUT';$transportMode='timeout';controller()->start('HR-TIMEOUT');$before=$calls;controller()->start('HR-TIMEOUT');check($calls===$before&&row('HR-TIMEOUT')['status']==='creating','Timeout cannot charge twice');
 $transportMode='ok';(new \App\Libraries\PaymentStore())->transact('HR-TIMEOUT',static function(&$r){$r['createdAt']=gmdate(DATE_ATOM,time()-120);});
 controller()->refresh('HR-TIMEOUT');check($statusCalls===1&&row('HR-TIMEOUT')['status']==='paid','Status API recovers ambiguous checkout without new payment');
 controller()->refresh('HR-TIMEOUT');check($statusCalls===1,'Status checks rate limited');
 $snapshot['bookings'][0]['id']='HR-INVALID';$transportMode='evil-url';controller()->start('HR-INVALID');$before=$calls;controller()->start('HR-INVALID');check($calls===$before&&empty(row('HR-INVALID')['url']),'Untrusted checkout cannot redirect or retry');
 $settings['payments.provider']='ipaymu';$method=new \ReflectionMethod(\App\Controllers\Payments::class,'useDoku');check($method->invoke(controller(),'HR-DOKU'),'DOKU record remains pinned after config switch');
 (new \App\Libraries\PaymentStore())->transact('HR-OLD',static function(&$r){$r=['bookingId'=>'HR-OLD','userId'=>'member-a','amount'=>150000,'mode'=>'sandbox','status'=>'pending'];});
 $settings['payments.provider']='doku';check(!$method->invoke(controller(),'HR-OLD'),'Legacy iPaymu attempt stays pinned');
 if(isset($runtime)){$runtime->verify();check((glob(WRITEPATH.'ipaymu/*.json')?:[])===[],'SQL DOKU never falls back to JSON');}
 echo "PASS DOKU signatures, forged callbacks, amounts, idempotency, timeout recovery, provider pinning and durable storage\n";
}finally{
 foreach(glob(WRITEPATH.'ipaymu/*')?:[] as $f)unlink($f);@rmdir(WRITEPATH.'ipaymu');if(is_file(WRITEPATH.'storage-runtime.lock'))unlink(WRITEPATH.'storage-runtime.lock');@rmdir(WRITEPATH);
}
}
