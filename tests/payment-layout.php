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
 if(in_array($status,['unpaid','failed','pending'],true))check(str_contains($id,'Online Payment'),'One clear pay action');
 if($status==='unpaid'||$status==='failed')check(str_contains($id,'name="consent" value="yes" required'),'Consent retained');
 if($status==='paid'||$status==='refunded')check(!str_contains($id,'payment-action'),'No new payment action after completion');
 if($status==='pending')check(str_contains($id,'href="https://sandbox.ipaymu.com/payment/test"'),'Existing checkout reused');
}
// Both providers use the same public label. DOKU can still refresh a resumable checkout.
foreach (['iPaymu', 'DOKU'] as $provider) {
    $vars['providerLabel'] = $provider;
    $vars['record'] = ['status' => 'pending', 'reference' => 'HR-REF', 'mode' => 'sandbox'];
    $vars['checkoutUrl'] = 'https://checkout.example.test/session';
    $vars['record']['paymentMethods'] = ['VIRTUAL_ACCOUNT_DOKU','CREDIT_CARD'];
    $html = (new LayoutHarness())->render($vars);
    check(substr_count($html, 'Online Payment ↗') === 2, 'Neutral checkout CTA in both languages');
    check(!preg_match('/ipaymu|doku/i', strip_tags($html)), 'Provider names are absent from visible payment text');
    check(str_contains($html, 'href="https://checkout.example.test/session"'), 'Provider checkout URL retained');
    check(str_contains($html, 'Metode pembayaran tersedia') === ($provider === 'DOKU'), 'Show methods only for a resumable DOKU session');
    check(str_contains($html, '/refresh') === ($provider === 'DOKU'), 'Provider-specific refresh behavior retained');
}
echo "Passed payment layout: one primary action, no diagnostic controls/raw errors, consent, checkout reuse and completed payment states.\n";
