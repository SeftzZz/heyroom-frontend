<?php
require __DIR__.'/../app/Libraries/Ipaymu.php';
function check($v,$why){if(!$v)throw new RuntimeException($why);}
class FakeProviderResponse {function getStatusCode(){return 200;}function getBody(){return json_encode(['Status'=>401,'Message'=>'unauthorized signature','Data'=>null]);}}
class FakeProviderClient {function post($url,$options){return new FakeProviderResponse();}}
function service($name){return new FakeProviderClient();}
$api=new App\Libraries\Ipaymu('123456789','test-only-not-real','sandbox');
try{$api->request('payment',['returnUrl'=>'https://heyroom.test/payment/HR-TEST']);throw new Exception('Accepted rejected request');}
catch(RuntimeException $e){check($e->getMessage()==='ipaymu-api-401','Preserve API code');}
check($api->failureDetails()===['httpStatus'=>200,'apiStatus'=>401,'reason'=>'unauthorized-signature'],'Distinguish HTTP and API rejection and classify provider message');
foreach(['secret-key-value','customer@example.test','https://private.test/?token=secret',null,['raw'=>'secret']] as $value)check(App\Libraries\Ipaymu::safeFailureReason($value)==='unclassified','Never expose arbitrary provider response text');
check(App\Libraries\Ipaymu::safeFailureReason('unauthorized credential')==='unauthorized-credential','Credential rejection classified');
echo "Passed web diagnostics: HTTP/API distinction, signature/credential classification and redaction of arbitrary provider messages.\n";
