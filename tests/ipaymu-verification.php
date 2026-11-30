<?php
// No database, network, credentials or provider payment calls.
require __DIR__.'/../app/Libraries/Ipaymu.php';
use App\Libraries\Ipaymu;
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
function rejects(callable $f,$why){try{$f();}catch(RuntimeException $e){check($e->getMessage()==='payment-mismatch',$why.' (wrong error)');return;}throw new RuntimeException('Expected rejection: '.$why);}
$record=['bookingId'=>'HR-FIXTURE','userId'=>'fixture-member','mode'=>'sandbox','sessionId'=>'fixture-session','reference'=>'fixture-reference','amount'=>120000,'status'=>'pending'];
$response=['TransactionId'=>1234,'SessionId'=>'fixture-session','ReferenceId'=>'fixture-reference','SubTotal'=>120000,'Fee'=>3000,'Amount'=>122160,'Status'=>7,'StatusDesc'=>'Escrow','PaidStatus'=>'paid'];
$original=$response;$calls=0;
$api=new Ipaymu('123456789','fixture-key-only-not-real','sandbox',function($url,$body,$headers)use(&$response,&$calls){check($url==='https://sandbox.ipaymu.com/api/v2/transaction','Only transaction verification allowed');check(json_decode($body,true)===['transactionId'=>'1234'],'Exact transaction requested');$calls++;return $response;});
$paid=$api->verify($record,'1234');
check($paid['status']==='paid'&&$paid['amount']===120000,'Escrow paid recognized; booking principal unchanged');
check($paid['providerAmount']===122160&&$paid['providerSubTotal']===120000&&$paid['providerFee']===3000&&$paid['providerStatus']===7,'Separate provider fee/amount audit');
check($record['status']==='pending','Verification does not mutate caller before persistence');
foreach(['TransactionId'=>999,'SessionId'=>'another-session','ReferenceId'=>'another-ref','SubTotal'=>119999,'Amount'=>119999] as $key=>$value){$response=array_replace($original,[$key=>$value]);rejects(fn()=>$api->verify($record,'1234'),'Reject mismatch '.$key);}
foreach([null,0,-1,'NaN','INF',[],true] as $value){$response=array_replace($original,['SubTotal'=>$value]);rejects(fn()=>$api->verify($record,'1234'),'Reject invalid subtotal');}
$response=array_replace($original,['SubTotal'=>119999,'Amount'=>120000]);rejects(fn()=>$api->verify($record,'1234'),'Cannot fall back from mismatched subtotal to matching amount');
$response=$original;unset($response['SubTotal']);rejects(fn()=>$api->verify($record,'1234'),'Fee inclusive amount alone cannot prove principal');
$response['Amount']=120000;$response['Status']=1;check($api->verify($record,'1234')['status']==='paid','Legacy exact amount without subtotal retained');
foreach(['unpaid','pending','',null] as $value){$response=array_replace($original,['PaidStatus'=>$value]);check($api->verify($record,'1234')['status']==='pending','Escrow alone never means paid');}
foreach([1=>'paid',6=>'paid',0=>'pending',2=>'cancelled',3=>'refunded',4=>'failed',5=>'failed',-2=>'expired',99=>'pending'] as $status=>$expected){$response=array_replace($original,['Status'=>$status]);check($api->verify($record,'1234')['status']===$expected,'Existing status mapping '.$status);}
$response=array_replace($original,['Status'=>0,'PaidStatus'=>'unpaid']);check($api->verify($paid,'1234')['status']==='paid','Delayed pending cannot undo verified payment');
$response=array_replace($original,['Status'=>3]);$refunded=$api->verify($paid,'1234');check($refunded['status']==='refunded','Verified refund allowed');
$response=$original;check($api->verify($refunded,'1234')['status']==='refunded','Delayed paid cannot undo refund');
echo "PASS fee-inclusive subtotal verification, paid escrow, identity/money rejection, legacy responses and monotonic payment/refund status; no provider calls\n";
