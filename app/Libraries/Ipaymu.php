<?php
namespace App\Libraries;

/** Signed iPaymu transport. Only fixed provider hosts may receive credentials. */
class Ipaymu
{
    private ?array $lastFailure=null;
    public function failureDetails(): ?array {return $this->lastFailure;}
    public static function safeFailureReason(mixed $message): string
    {
        if(!is_string($message))return 'unclassified';
        return match(strtolower(trim($message))){
            'unauthorized signature'=>'unauthorized-signature',
            'unauthorized credential'=>'unauthorized-credential',
            'unauthorized'=>'unauthorized',
            'invalid header param - va is required'=>'missing-va-header',
            'invalid header param - signature is required'=>'missing-signature-header',
            default=>'unclassified'
        };
    }
    public function __construct(private string $va, private string $key, private string $mode='sandbox', private $transport=null) {}
    public static function configured(): self {return new self((string)env('ipaymu.va',''),(string)env('ipaymu.apiKey',''),(string)env('ipaymu.mode','sandbox'));}
    public function configurationIssue(): ?string
    {
        if(!filter_var(env('ipaymu.enabled',false),FILTER_VALIDATE_BOOLEAN))return 'ipaymu-disabled';
        if(!in_array($this->mode,['sandbox','production'],true))return 'ipaymu-invalid-mode';
        if(!preg_match('/^[0-9]{6,30}$/',$this->va))return 'ipaymu-invalid-va';
        if(strlen($this->key)<16)return 'ipaymu-missing-key';
        return null;
    }
    public function enabled(): bool {return $this->configurationIssue()===null;}
    public function mode(): string {return $this->mode;}
    public function signature(string $body): string {return hash_hmac('sha256','POST:'.$this->va.':'.hash('sha256',$body).':'.$this->key,$this->key);}
    public function request(string $path,array $data): array
    {
        $this->lastFailure=null;
        if(!in_array($path,['payment','transaction','balance'],true)||!in_array($this->mode,['sandbox','production'],true))throw new \RuntimeException('invalid-provider');
        // PHP and JavaScript examples encode Unicode differently. Try the PHP form first.
        $bodies=array_values(array_unique([
            json_encode($data,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),
            json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
        ]));
        $url='https://'.($this->mode==='production'?'my':'sandbox').'.ipaymu.com/api/v2/'.$path;
        foreach($bodies as $index=>$body){
            $headers=['Content-Type'=>'application/json','Accept'=>'application/json','va'=>$this->va,'signature'=>$this->signature($body),'timestamp'=>gmdate('YmdHis')];
            if($this->transport)return ($this->transport)($url,$body,$headers);
            $r=service('curlrequest')->post($url,['body'=>$body,'headers'=>$headers,'http_errors'=>false,'allow_redirects'=>false,'timeout'=>20,'connect_timeout'=>5]);
            $value=json_decode($r->getBody(),true,64,JSON_THROW_ON_ERROR);
            if($r->getStatusCode()===200&&(int)($value['Status']??0)===200&&is_array($value['Data']??null)){
                $this->lastFailure=null;return $value['Data'];
            }
            $this->lastFailure=['httpStatus'=>$r->getStatusCode(),'apiStatus'=>(int)($value['Status']??$r->getStatusCode()),'reason'=>self::safeFailureReason($value['Message']??null)];
            // An explicit signature rejection did not create a checkout. Never retry timeouts,
            // credential failures, unknown replies, successful requests or identical JSON bodies.
            $retry=$path==='payment'&&$index===0&&count($bodies)===2&&in_array($r->getStatusCode(),[200,401],true)&&$this->lastFailure['apiStatus']===401&&$this->lastFailure['reason']==='unauthorized-signature';
            if(!$retry)throw new \RuntimeException('ipaymu-api-'.$this->lastFailure['apiStatus']);
        }
        throw new \RuntimeException('ipaymu-api-'.($this->lastFailure['apiStatus']??0));
    }

    /** Authenticates a read-only request; never returns balances to the caller. */
    public function checkAuthentication(): void
    {
        if(!$this->enabled())throw new \RuntimeException($this->configurationIssue());
        $data=$this->request('balance',['account'=>$this->va]);
        if((string)($data['Va']??'')!==$this->va)throw new \RuntimeException('ipaymu-account-mismatch');
    }
    public function checkoutUrl(string $url): bool
    {
        $p=parse_url($url);
        if(!$p||($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['port']))return false;
        if(($p['host']??'')===($this->mode==='production'?'my':'sandbox').'.ipaymu.com')return str_starts_with($p['path']??'','/payment/');
        return $this->mode==='sandbox'&&($p['host']??'')==='sandbox-payment.ipaymu.com'&&($p['path']??'')==='/'&&!isset($p['query'])&&preg_match('~^/[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$~i',$p['fragment']??'')===1;
    }
    public function validCallback(array $data,string $signature,bool $form=false): bool
    {
        if(!preg_match('/^[a-f0-9]{64}$/i',$signature))return false;
        unset($data['signature']);
        if($form){foreach(['trx_id','status_code','transaction_status_code','paid_off'] as $k)if(isset($data[$k]))$data[$k]=(int)$data[$k];if(isset($data['is_escrow']))$data['is_escrow']=in_array($data['is_escrow'],['true','1',1,true],true);if(($data['additional_info']??null)==='[]'||!array_key_exists('additional_info',$data))$data['additional_info']=[];}
        ksort($data,SORT_STRING);return hash_equals(hash_hmac('sha256',json_encode($data,JSON_THROW_ON_ERROR),$this->va),strtolower($signature));
    }
    public function verify(array $record,string $transactionId): array
    {
        if(!preg_match('/^[0-9]{1,30}$/',$transactionId))throw new \RuntimeException('invalid-transaction');
        $d=$this->request('transaction',['transactionId'=>$transactionId]);
        if((string)($d['TransactionId']??'')!==$transactionId||(string)($d['SessionId']??'')!==$record['sessionId']||(string)($d['ReferenceId']??'')!==$record['reference'])throw new \RuntimeException('payment-mismatch');
        // SubTotal is the order value; Amount can include provider/buyer fees.
        // An explicitly present invalid SubTotal must never fall back to Amount.
        $principal=array_key_exists('SubTotal',$d)?$d['SubTotal']:($d['Amount']??null);
        $validMoney=static fn($v)=>is_numeric($v)&&is_finite((float)$v)&&(float)$v>0;
        if(!$validMoney($record['amount']??null)||!$validMoney($principal)||(float)$principal!==(float)$record['amount']||!$validMoney($d['Amount']??null)||(float)$d['Amount']<(float)$principal)throw new \RuntimeException('payment-mismatch');
        $status=(int)($d['Status']??999);
        $paidStatus=is_string($d['PaidStatus']??null)?strtolower(trim($d['PaidStatus'])):'';
        // Escrow is paid by the buyer but has not been released to the merchant.
        $next=(in_array($status,[1,6],true)||($status===7&&$paidStatus==='paid'))?'paid':match($status){3=>'refunded',2=>'cancelled',4,5=>'failed',-2=>'expired',default=>'pending'};
        // Preserve the booking principal for downstream reconciliation; audit fees separately.
        $record['providerStatus']=$status;$record['providerPaidStatus']=$paidStatus;
        $record['providerSubTotal']=$principal;$record['providerAmount']=$d['Amount'];
        if(is_numeric($d['Fee']??null)&&is_finite((float)$d['Fee'])&&(float)$d['Fee']>=0)$record['providerFee']=$d['Fee'];
        // Delayed pending/failure notifications must never undo a verified payment.
        if(($record['status']??'')==='refunded'||(($record['status']??'')==='paid'&&$next!=='refunded'))$next=$record['status'];
        $record['status']=$next;$record['transactionId']=$transactionId;$record['verifiedAt']=gmdate('c');return $record;
    }
}





