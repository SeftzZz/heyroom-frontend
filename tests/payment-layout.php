<?php
require __DIR__.'/../app/Libraries/PaymentStore.php';
function esc($v,$context='html'){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function base_url($p=''){return '/'.$p;}
class LayoutHarness {
 function extend($n){}function section($n){}function endSection(){}function include($n){}
 function render($vars){extract($vars);ob_start();include __DIR__.'/../app/Views/pages/payment.php';return ob_get_clean();}
}
function check($v,$why){if(!$v)throw new RuntimeException($why);}
$vars=['booking'=>['id'=>'HR-TEST','hotelName'=>'Test Hotel','status'=>'pending','checkin'=>'2026-12-01','checkout'=>'2026-12-02','total'=>820000],'record'=>null,'mode'=>'sandbox','enabled'=>true,'eligible'=>true,'paymentCsrf'=>'test','checkoutUrl'=>null,'message'=>'ipaymu-api-401 secret-debug-details'];
foreach(['unpaid','failed','pending','creating','paid','refunded'] as $status){
 $vars['record']=$status==='unpaid'?null:['status'=>$status,'reference'=>'HR-REF','mode'=>'sandbox','failureCode'=>'ipaymu-api-401'];
 $vars['checkoutUrl']=$status==='pending'?'https://sandbox.ipaymu.com/payment/test':null;
 $html=(new LayoutHarness())->render($vars);
 preg_match('/<section data-page-lang="id".*?<\/section>/s',$html,$match);$id=$match[0];
 check(substr_count($id,'payment-action')<=1,'At most one primary action per language/state');
 check(!str_contains($html,'/check-auth'),'No diagnostic action on customer page');
 check(!str_contains($html,'secret-debug-details'),'No raw diagnostic flash on customer page');
 if(in_array($status,['unpaid','failed','pending'],true))check(str_contains($id,'Bayar dengan iPaymu'),'One clear pay action');
 if($status==='unpaid'||$status==='failed')check(str_contains($id,'name="consent" value="yes" required'),'Consent retained');
 if($status==='paid'||$status==='refunded')check(!str_contains($id,'payment-action'),'No new payment action after completion');
 if($status==='pending')check(str_contains($id,'href="https://sandbox.ipaymu.com/payment/test"'),'Existing checkout reused');
}
echo "Passed payment layout: one primary action, no diagnostic controls/raw errors, consent, checkout reuse and completed payment states.\n";
