<?php
namespace App\Libraries\Business;
/** One mapping shared by the importer and explicit normalized payment adapter. */
class PaymentMapping
{
    public const FIELDS=['reference'=>'reference','mode'=>'environment','amount'=>'amount','status'=>'status','sessionId'=>'session_id','url'=>'checkout_url','transactionId'=>'transaction_id','notifyHash'=>'notify_token_hash','consentedAt'=>'consented_at','termsVersion'=>'terms_version','expiresAt'=>'expires_at','verifiedAt'=>'verified_at','failureCode'=>'failure_code','createdAt'=>'created_at','providerRespondedAt'=>'provider_responded_at','rejectedAt'=>'rejected_at','recoveredAt'=>'recovered_at','checkoutRecoveredAt'=>'checkout_recovered_at'];
    public static function row(array $r,int $intent,?int $previous=null): array {
        $out=['intent_id'=>$intent,'provider'=>'ipaymu','currency'=>'IDR','previous_attempt_id'=>$previous];
        foreach(self::FIELDS as $json=>$sql){
            $v=$r[$json]??null;
            if($json==='amount')$v=Values::money($v);
            elseif(str_ends_with($json,'At'))$v=Values::utc($v);
            elseif(in_array($json,['sessionId','url','transactionId','failureCode','termsVersion'],true))$v=Values::nullable($v);
            $out[$sql]=$v;
        }
        foreach(['httpStatus'=>'provider_http_status','apiStatus'=>'provider_api_status','reason'=>'provider_failure_reason'] as $json=>$sql)$out[$sql]=$r['providerFailure'][$json]??null;
        $out['recovery_evidence_json']=isset($r['recoveryEvidence'])?Values::json($r['recoveryEvidence']):null;
        return $out;
    }
    public static function record(array $row,string $booking,string $member): array {
        $out=['bookingId'=>$booking,'userId'=>$member];
        foreach(self::FIELDS as $json=>$sql){
            if(($row[$sql]??null)===null)continue;
            $v=$row[$sql];if($json==='amount')$v=Values::integerMoney($v);elseif(str_ends_with($json,'At'))$v=Values::iso($v);$out[$json]=$v;
        }
        $failure=[];foreach(['httpStatus'=>'provider_http_status','apiStatus'=>'provider_api_status','reason'=>'provider_failure_reason'] as $json=>$sql)if(($row[$sql]??null)!==null)$failure[$json]=$json==='reason'?$row[$sql]:(int)$row[$sql];
        if($failure)$out['providerFailure']=$failure;
        if(($row['recovery_evidence_json']??null)!==null)$out['recoveryEvidence']=json_decode($row['recovery_evidence_json'],true,64,JSON_THROW_ON_ERROR);
        return $out;
    }
}
