<?php
require dirname(__DIR__).'/app/Libraries/ReportPaymentDelivery.php';
function env($key,$default=null){return true;}
function config($name){throw new RuntimeException('Unexpected backend call');}
use App\Libraries\ReportPaymentDelivery;
// None of these states is allowed to call a backend or create a report job.
foreach([['status'=>'paid','mode'=>'sandbox','verifiedAt'=>'now','bookingId'=>'HR-X'],['status'=>'pending','mode'=>'production','verifiedAt'=>'now','bookingId'=>'HR-X'],['status'=>'paid','mode'=>'production','bookingId'=>'HR-X'],['status'=>'paid','mode'=>'production','verifiedAt'=>'now','bookingId'=>'HR-OTHER']] as $record)ReportPaymentDelivery::dispatch('HR-X',$record);
echo "PASS only verified production payments may cross the private backend API\n";
