<?php
namespace App\Libraries;

/** DOKU Checkout non-SNAP. Credentials only go to the fixed API hosts. */
final class Doku
{
    public function __construct(private string $clientId, private string $secret, private string $environment='sandbox', private bool $active=false, private $transport=null) {}
    public static function configured(): self
    {
        return new self((string)env('doku.clientId',''),(string)env('doku.secretKey',''),(string)env('doku.mode','sandbox'),filter_var(env('doku.enabled',false),FILTER_VALIDATE_BOOLEAN));
    }
    public function mode(): string {return $this->environment;}
    public function clientId(): string {return $this->clientId;}
    public function configurationIssue(): ?string
    {
        if(!$this->active)return 'doku-disabled';
        if(!in_array($this->environment,['sandbox','production'],true))return 'doku-invalid-mode';
        if(!preg_match('/^[A-Za-z0-9-]{5,100}$/D',$this->clientId))return 'doku-invalid-client';
        if(strlen($this->secret)<16||str_contains($this->secret,"\n"))return 'doku-missing-secret';
        return null;
    }
    public function enabled(): bool {return $this->configurationIssue()===null;}
    public function signature(string $target,string $requestId,string $timestamp,?string $body): string
    {
        $components='Client-Id:'.$this->clientId."\nRequest-Id:".$requestId."\nRequest-Timestamp:".$timestamp."\nRequest-Target:".$target;
        if($body!==null)$components.="\nDigest:".base64_encode(hash('sha256',$body,true));
        return 'HMACSHA256='.base64_encode(hash_hmac('sha256',$components,$this->secret,true));
    }
    public function request(string $method,string $target,?array $data,string $requestId): array
    {
        if(!$this->enabled())throw new \RuntimeException($this->configurationIssue());
        if(!(($method==='POST'&&$target==='/checkout/v1/payment')||($method==='GET'&&preg_match('~^/orders/v1/status/[A-Za-z0-9-]{1,64}$~D',$target))))throw new \RuntimeException('invalid-doku-endpoint');
        $body=$data===null?null:json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $timestamp=gmdate('Y-m-d\TH:i:s\Z');
        $headers=['Client-Id'=>$this->clientId,'Request-Id'=>$requestId,'Request-Timestamp'=>$timestamp,'Signature'=>$this->signature($target,$requestId,$timestamp,$body),'Accept'=>'application/json','Content-Type'=>'application/json'];
        $url=($this->environment==='production'?'https://api.doku.com':'https://api-sandbox.doku.com').$target;
        if($this->transport)$reply=($this->transport)($method,$url,$body,$headers);
        else {
            $options=['headers'=>$headers,'http_errors'=>false,'allow_redirects'=>false,'timeout'=>20,'connect_timeout'=>5];
            if($body!==null)$options['body']=$body;
            $response=service('curlrequest')->request($method,$url,$options);
            $raw=$response->getBody();if(strlen($raw)>262144)throw new \RuntimeException('doku-invalid-response');
            $reply=['status'=>$response->getStatusCode(),'body'=>$raw];
        }
        if(($reply['status']??0)!==200)throw new \RuntimeException('doku-api-unavailable');
        $value=json_decode($reply['body'],true,64,JSON_THROW_ON_ERROR);
        if(!is_array($value))throw new \RuntimeException('doku-invalid-response');
        return $value;
    }
    public static function money(mixed $value): ?int
    {
        if(is_float($value)&&is_finite($value)&&floor($value)===$value&&$value>0&&$value<=999999999999)return (int)$value;
        if(is_int($value))return $value>0&&$value<=999999999999?$value:null;
        if(is_string($value)&&preg_match('/^[0-9]{1,12}(?:\.0{1,2})?$/D',$value)&&((int)$value)>0)return (int)$value;
        return null;
    }
    public function checkoutUrl(string $url): bool
    {
        $p=parse_url($url);$host=$this->environment==='production'?'jokul.doku.com':'sandbox.doku.com';
        return $p&&($p['scheme']??'')==='https'&&($p['host']??'')===$host&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['port'])&&!isset($p['query'])&&!isset($p['fragment'])&&preg_match('~^/checkout-link(?:-v2)?/[A-Za-z0-9_-]{1,256}$~D',$p['path']??'')===1;
    }
    /** Raw request bytes must be signed, never a re-encoded JSON document. */
    public function authentic(string $target,string $body,array $headers): bool
    {
        if(!$this->enabled()||($headers['Client-Id']??'')!==$this->clientId)return false;
        $id=$headers['Request-Id']??'';$time=$headers['Request-Timestamp']??'';$sig=$headers['Signature']??'';
        if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,128}$/D',$id)||!is_string($time)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$time)||!is_string($sig))return false;
        // Provider retries may carry an older timestamp. Exact invoice matching and monotonic,
        // idempotent state transitions make authentic duplicate notifications harmless.
        return hash_equals($this->signature($target,$id,$time,$body),$sig);
    }
    public function checkout(array $record,array $booking,array $user,string $returnUrl,string $notifyUrl): array
    {
        if(self::money($record['amount']??null)===null)throw new \RuntimeException('invalid-doku-amount');
        foreach([$returnUrl,$notifyUrl] as $url){$p=parse_url($url);if(($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass']))throw new \RuntimeException('invalid-callback-url');}
        $payload=['order'=>['amount'=>$record['amount'],'invoice_number'=>$record['reference'],'currency'=>'IDR','callback_url'=>$returnUrl,'callback_url_result'=>$returnUrl,'auto_redirect'=>true],
            'payment'=>['payment_due_date'=>60],
            'customer'=>['name'=>$booking['contact']['name']??$user['name'],'email'=>$booking['contact']['email']??$user['email'],'phone'=>$booking['contact']['phone']??$user['phone']],
            'additional_info'=>['override_notification_url'=>$notifyUrl]];
        $reply=$this->request('POST','/checkout/v1/payment',$payload,$record['requestId']);
        $response=$reply['response']??[];
        if(($response['order']['invoice_number']??null)!==$record['reference']||self::money($response['order']['amount']??null)!==$record['amount']||($response['order']['currency']??'IDR')!=='IDR')throw new \RuntimeException('doku-checkout-mismatch');
        $url=$response['payment']['url']??'';
        if(!is_string($url)||!$this->checkoutUrl($url))throw new \RuntimeException('invalid-doku-checkout');
        $methods = [];
        foreach ((array) ($response['payment']['payment_method_types'] ?? []) as $code) {
            if (is_string($code) && preg_match('/^[A-Z][A-Z0-9_]{1,63}$/D', $code)) {
                $methods[$code] = $code;
                if (count($methods) >= 40) {
                    break;
                }
            }
        }
        return ['url'=>$url,'paymentMethods'=>array_values($methods),'sessionId'=>(string)($response['order']['session_id']??''),'providerExpiresAt'=>(string)($response['payment']['expired_date']??'')];
    }
    /** Called only after an authentic notification or an authenticated HTTPS status response. */
    public function reconcile(array $record,array $data,string $source): array
    {
        if(($record['provider']??'')!=='doku'||($record['mode']??'')!==$this->environment||($record['clientId']??'')!==$this->clientId)throw new \RuntimeException('doku-account-mismatch');
        if(($data['order']['invoice_number']??null)!==$record['reference']||self::money($data['order']['amount']??null)!==$record['amount']||($data['order']['currency']??'IDR')!=='IDR')throw new \RuntimeException('doku-payment-mismatch');
        $original=$data['transaction']['original_request_id']??null;
        if($original!==null&&$original!==$record['requestId'])throw new \RuntimeException('doku-request-mismatch');
        $status=$data['transaction']['status']??'';
        if(!is_string($status)||!in_array($status,['SUCCESS','FAILED','PENDING','EXPIRED','TIMEOUT','REDIRECT','REFUNDED','VOIDED'],true))throw new \RuntimeException('doku-unknown-status');
        $record['providerStatus']=$status;
        $record['providerCheckedAt']=gmdate(DATE_ATOM);
        // Checkout FAILED is not final: the customer may change payment method.
        // Refunds require separate reconciliation; never undo an acknowledged paid booking here.
        if($status==='REFUNDED')$record['refundReviewRequired']=true;
        if($status==='SUCCESS'){
            $record['status']='paid';$record['verifiedAt']??=gmdate(DATE_ATOM);
            $record['verificationSource']=$source;
        }elseif(($record['status']??'')!=='paid'&&$status==='EXPIRED')$record['status']='expired';
        return $record;
    }
    public function verify(array $record): array
    {
        $value=$this->request('GET','/orders/v1/status/'.$record['reference'],null,bin2hex(random_bytes(16)));
        return $this->reconcile($record,$value,'doku-status-api');
    }
}
