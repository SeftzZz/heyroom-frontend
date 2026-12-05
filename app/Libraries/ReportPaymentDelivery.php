<?php
namespace App\Libraries;
/** Only verified production provider records cross the existing private member API. */
class ReportPaymentDelivery
{
    public static function dispatch(string $id,array $record): void
    {
        if(!filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))return;
        if(($record['status']??'')!=='paid'||($record['mode']??'')!=='production'||empty($record['verifiedAt'])||($record['bookingId']??'')!==$id)return;
        $key=config('MemberSync')->sharedKey;if(strlen($key)<64)throw new \RuntimeException('member-sync-not-configured');
        $base=rtrim(config('PublishedContent')->baseURL,'/');$parts=parse_url($base);
        if(($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment']))throw new \RuntimeException('invalid-backend-url');
        $data=array_intersect_key($record,array_flip(['bookingId','userId','amount','reference','mode','status','verifiedAt']));
        $data['provider']=($record['provider']??'ipaymu')==='doku'?'doku':'ipaymu';
        $body=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$time=(string)time();$nonce=bin2hex(random_bytes(16));
        $r=service('curlrequest')->post($base.'/api/v1/member/payment',['body'=>$body,'headers'=>['Content-Type'=>'application/json','Accept'=>'application/json','X-HeyRoom-Time'=>$time,'X-HeyRoom-Nonce'=>$nonce,'X-HeyRoom-Signature'=>hash_hmac('sha256',"payment\n".$time."\n".$nonce."\n".$body,$key)],'timeout'=>15,'connect_timeout'=>5,'http_errors'=>false,'allow_redirects'=>false]);
        $value=json_decode($r->getBody(),true,32,JSON_THROW_ON_ERROR);
        if($r->getStatusCode()!==200||($value['accepted']??false)!==true)throw new \RuntimeException('paid-booking-sync-pending');
        (new PaymentStore)->transact($id,static function(&$current)use($record){if(($current['reference']??'')===$record['reference']&&($current['status']??'')==='paid')$current['reportDispatchedAt']=gmdate(DATE_ATOM);});
    }
    public static function retry(): array
    {
        if(!filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))return ['disabled'=>true,'accepted'=>0,'pending'=>0];
        $sent=0;$pending=0;
        foreach((new PaymentStore())->all() as $r){if(($r['status']??'')!=='paid'||($r['mode']??'')!=='production'||!empty($r['reportDispatchedAt']))continue;
            try{self::dispatch($r['bookingId'],$r);$sent++;}catch(\Throwable){$pending++;}
        }
        return ['accepted'=>$sent,'pending'=>$pending];
    }
}

