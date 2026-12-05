<?php
namespace CodeIgniter\Exceptions {class PageNotFoundException extends \RuntimeException {public static function forPageNotFound(){return new self();}}}
namespace App\Controllers {class BaseController {public $request;public $response;}}
namespace {
define('ENVIRONMENT','testing');define('WRITEPATH',sys_get_temp_dir().'/heyroom-payment-http-'.bin2hex(random_bytes(8)).'/');
$settings=['ipaymu.enabled'=>true,'ipaymu.va'=>'123456789','ipaymu.apiKey'=>'test-only-api-key-not-real','ipaymu.mode'=>'sandbox'];
function env($k,$default=null){return $GLOBALS['settings'][$k]??$default;}
function config($k){return match($k){'App'=>(object)['baseURL'=>'https://heyroom.test/'],'MemberSync'=>(object)['sharedKey'=>str_repeat('a',64)],'PublishedContent'=>(object)['baseURL'=>'https://dashboard.test/'],default=>(object)[]};}
function base_url($path=''){return 'https://heyroom.test/'.$path;}
class TestSession {public $data=['member_token'=>'private-test-token','payment_csrf'=>'test-csrf'];function get($k){return $this->data[$k]??null;}function set($k,$v){$this->data[$k]=$v;}function setFlashdata($k,$v){$this->set($k,$v);}function getFlashdata($k){return $this->get($k);}}
$session=new TestSession();function session(){return $GLOBALS['session'];}
class TestResponse {public $status=200,$json,$body,$headers=[];function setStatusCode($v){$this->status=$v;return $this;}function setHeader($k,$v){$this->headers[$k]=$v;return $this;}function setJSON($v){$this->json=$v;return $this;}function setBody($v){$this->body=$v;return $this;}function to($url,$status=302){$this->headers['Location']=$url;$this->status=$status;return $this;}function getStatusCode(){return $this->status;}function getBody(){return json_encode($this->json);}}
function log_message($level,$message,$context=[]){}
function redirect(){return new TestResponse();}
class TestRequest {public $post=['payment_csrf'=>'test-csrf','consent'=>'yes'],$headers=['Origin'=>'https://heyroom.test'],$body='';function getPost($k){return $this->post[$k]??null;}function getHeaderLine($k){return $this->headers[$k]??'';}function getBody(){return $this->body;}}
$booking=['id'=>'HR-TEST','userId'=>'member-a','hotelName'=>'Hotel Test','total'=>150000,'status'=>'confirmed','checkin'=>'2026-12-01','checkout'=>'2026-12-02','contact'=>['name'=>'Test','email'=>'test@example.test','phone'=>'081234567890']];
$snapshot=['user'=>['id'=>'member-a','name'=>'Test','email'=>'test@example.test','phone'=>'081234567890'],'bookings'=>[$booking],'payments'=>[]];
$paymentCalls=0;$transactionCalls=0;$notifyUrl='';$providerFailure=false;$providerAuthFailure=false;
class TestTransport {function post($url,$options){
 global $snapshot,$paymentCalls,$transactionCalls,$notifyUrl,$providerFailure,$providerAuthFailure;
 $r=new TestResponse();
 if(str_starts_with($url,'https://dashboard.test/')){$r->json=$snapshot;return $r;}
 if(str_ends_with($url,'/balance')){$r->json=['Status'=>200,'Data'=>['Va'=>'123456789']];return $r;}
 $data=json_decode($options['body'],true);
 if(str_ends_with($url,'/payment')){$paymentCalls++;$notifyUrl=$data['notifyUrl'];if($providerAuthFailure)throw new \RuntimeException('ipaymu-api-401');if($providerFailure)throw new \RuntimeException('timeout');$r->json=['Status'=>200,'Data'=>['SessionID'=>'provider-session','Url'=>($GLOBALS['testInvalidUrl']??false)?'https://untrusted.example/checkout':'https://sandbox.ipaymu.com/payment/provider-session']];}
 else{$transactionCalls++;$record=(new \App\Libraries\PaymentStore())->transact('HR-TEST',fn(&$r)=>$r);$r->json=['Status'=>200,'Data'=>array_replace(['TransactionId'=>1234,'SessionId'=>'provider-session','ReferenceId'=>$record['reference'],'Amount'=>150000,'Status'=>1],$GLOBALS['verificationOverride']??[])];}
 return $r;
}}
function service($name){return new TestTransport();}
foreach(['Ipaymu','PaymentStore','MemberSnapshot'] as $file)require __DIR__.'/../app/Libraries/'.$file.'.php';require __DIR__.'/../app/Controllers/Payments.php';
function controller(){ $c=new \App\Controllers\Payments();$c->request=new TestRequest();$c->response=new TestResponse();return $c;}
function check($v,$m){if(!$v)throw new \RuntimeException($m);}
try{
 $settings['heyroom.storage']='mysql';$settings['heyroom.storageConnectionFile']=WRITEPATH.'missing-private.json';$c=controller();$c->start('HR-TEST');check($paymentCalls===0,'SQL unavailable never falls back to JSON or calls provider');unset($settings['heyroom.storage'],$settings['heyroom.storageConnectionFile']);
 if(in_array('--sql',$argv??[],true)){require_once __DIR__.'/../app/Libraries/Runtime/Store.php';$dsn=getenv('RUNTIME_TEST_FRONTEND_DSN');$runtimeDb=new \PDO($dsn?:'sqlite::memory:',getenv('RUNTIME_TEST_USER')?:null,getenv('RUNTIME_TEST_PASSWORD')?:null);if($dsn){$database=$runtimeDb->query('SELECT DATABASE()')->fetchColumn();check(is_string($database)&&preg_match('/^heyroom_test_[a-z0-9_]+$/D',$database),'Guard disposable MySQL target');check($runtimeDb->query('SHOW TABLES')->fetchColumn()===false,'SQL test target must be empty');}\App\Libraries\Runtime\Schema::create($runtimeDb,'frontend');$runtimeStore=new \App\Libraries\Runtime\Store($runtimeDb,'frontend');$property=new \ReflectionProperty(\App\Libraries\RuntimeStorage::class,'store');$property->setValue(null,$runtimeStore);$settings['heyroom.storage']='mysql';}

 $c=controller();$c->request->post['payment_csrf']='bad';check($c->start('HR-TEST')->status===403,'CSRF rejected');check($paymentCalls===0,'No provider call before CSRF');
 $c=controller();$c->request->headers['Origin']='https://evil.test';check($c->start('HR-TEST')->status===403,'cross-origin rejected');
 $settings['ipaymu.mode']='production';$snapshot['bookings'][0]['status']='pending';check(\App\Libraries\PaymentStore::eligible($snapshot['bookings'][0],[]),'Production pending booking may use checkout');$snapshot['bookings'][0]['status']='confirmed';$settings['ipaymu.mode']='sandbox';
 $snapshot['user']['id']='another-member';controller()->start('HR-TEST');check($paymentCalls===0,'Wrong member cannot charge');$snapshot['user']['id']='member-a';
 $result=controller()->start('HR-TEST');check($result->status===303&&$result->headers['Location']==='https://sandbox.ipaymu.com/payment/provider-session','Checkout redirect');
 controller()->start('HR-TEST');check($paymentCalls===1,'Duplicate start reuses session');
 $record=(new \App\Libraries\PaymentStore())->transact('HR-TEST',fn(&$r)=>$r);check($record['status']==='pending','Return URL does not mark paid');
 $parts=explode('/',$notifyUrl);$token=end($parts);$payload=['trx_id'=>1234,'status_code'=>1,'sid'=>'provider-session','reference_id'=>$record['reference'],'amount'=>'150000'];ksort($payload,SORT_STRING);
 $c=controller();$c->request->headers=['Content-Type'=>'application/json','X-Signature'=>str_repeat('0',64)];$c->request->body=json_encode($payload);check($c->notify('HR-TEST',$token)->status===401,'Reject forged notification');check($transactionCalls===0,'No verification for invalid callback');
 $c->request->headers['X-Signature']=hash_hmac('sha256',json_encode($payload),'123456789');check($c->notify('HR-TEST','wrong-token')->status===401,'Reject wrong callback token');
 $GLOBALS['verificationOverride']=['SubTotal'=>149999,'Amount'=>152160,'Status'=>7,'PaidStatus'=>'paid'];$c->response=new TestResponse();check($c->notify('HR-TEST',$token)->status===503,'Mismatched principal cannot mark payment paid');
 check((new \App\Libraries\PaymentStore())->transact('HR-TEST',fn(&$r)=>$r)['status']==='pending','Mismatch leaves pending payment unchanged');
 $GLOBALS['verificationOverride']=['SubTotal'=>150000,'Amount'=>152160,'Fee'=>3000,'Status'=>7,'PaidStatus'=>'paid'];
 $c->response=new TestResponse();check($c->notify('HR-TEST',$token)->status===200,'Accept independently verified fee-inclusive paid escrow notification');
 check((new \App\Libraries\PaymentStore())->transact('HR-TEST',fn(&$r)=>$r)['status']==='paid','Persist verified payment');
 $c->response=new TestResponse();check($c->notify('HR-TEST',$token)->status===200,'Replay acknowledged');check($paymentCalls===1,'Replay never charges again');
 controller()->start('HR-TEST');check($paymentCalls===1,'Already paid cannot create another charge');
 $snapshot['bookings'][0]['id']='HR-TIMEOUT';$providerFailure=true;controller()->start('HR-TIMEOUT');$calls=$paymentCalls;controller()->start('HR-TIMEOUT');check($calls===$paymentCalls,'Ambiguous timeout blocks retry charge');
 $snapshot['bookings'][0]['id']='HR-PENDING';$snapshot['bookings'][0]['status']='pending';$providerFailure=false;
 $before=$paymentCalls;$result=controller()->start('HR-PENDING');check($paymentCalls===$before+1&&$result->status===303,'Sandbox pending opens checkout');
 $snapshot['bookings'][0]['id']='HR-PRODUCTION';$settings['ipaymu.mode']='production';$before=$paymentCalls;controller()->start('HR-PRODUCTION');check($paymentCalls===$before+1,'Production pending may request checkout');
 $settings['ipaymu.mode']='sandbox';$snapshot['bookings'][0]['id']='HR-AUTH-REJECTED';$providerAuthFailure=true;controller()->start('HR-AUTH-REJECTED');
 $rejected=(new \App\Libraries\PaymentStore())->transact('HR-AUTH-REJECTED',fn(&$r)=>$r);check(\App\Libraries\PaymentStore::retryableRejection($rejected),'Explicit provider 401 is marked rejected');
 $providerAuthFailure=false;$response=controller()->start('HR-AUTH-REJECTED');$retry=(new \App\Libraries\PaymentStore())->transact('HR-AUTH-REJECTED',fn(&$r)=>$r);
 check($response->status===303&&$retry['reference']!==$rejected['reference']&&$retry['previousAttempts'][0]['reference']===$rejected['reference'],'Explicit rejection retry preserves prior attempt');
 $session->data['ipaymu_auth_check_at']=0;$before=$paymentCalls;$response=controller()->checkAuth('HR-AUTH-REJECTED');
 check($response->status===303&&str_contains($session->get('payment_message'),'Web API authentication: OK')&&$paymentCalls===$before,'Web auth is read-only and uses authenticated booking context');
 controller()->checkAuth('HR-AUTH-REJECTED');check(str_contains($session->get('payment_message'),'30'),'Web auth rate limited');
 $c=controller();$c->request->post['payment_csrf']='wrong';check($c->checkAuth('HR-AUTH-REJECTED')->status===403,'Web auth requires CSRF');
 $providerFailure=false;$providerAuthFailure=false;$GLOBALS['testInvalidUrl']=true;
 $snapshot['bookings'][0]['id']='HR-INVALID-URL';controller()->start('HR-INVALID-URL');
 $invalid=(new \App\Libraries\PaymentStore())->transact('HR-INVALID-URL',fn(&$r)=>$r);
 check($invalid['sessionId']==='provider-session'&&$invalid['status']==='creating'&&$invalid['failureCode']==='invalid-checkout','Preserve successful provider session despite invalid URL');
 $calls=$paymentCalls;$response=controller()->start('HR-INVALID-URL');check($calls===$paymentCalls&&$response->headers['Location']!=='https://untrusted.example/checkout','Invalid checkout cannot redirect or create duplicate');
 if(isset($runtimeStore)){$runtimeStore->verify();check((glob(WRITEPATH.'ipaymu/*.json')?:[])===[],'SQL callbacks never write JSON');}
 echo "Passed payment controller: CSRF, origin, ownership, confirmation, duplicate checkout, forged callback, callback token, server verification, durable paid status, replay and ambiguous timeout.\n";
}finally{foreach(glob(WRITEPATH.'ipaymu/*')?:[] as $f)unlink($f);@rmdir(WRITEPATH.'ipaymu');if(is_file(WRITEPATH.'storage-runtime.lock'))unlink(WRITEPATH.'storage-runtime.lock');@rmdir(WRITEPATH);}
}





