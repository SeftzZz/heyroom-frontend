<?php
namespace App\Controllers;
use App\Libraries\{Ipaymu,PaymentStore,MemberSnapshot,PublishedContent};
require_once __DIR__.'/DokuPaymentFlow.php';
class Payments extends BaseController
{
    use DokuPaymentFlow;
    protected $helpers=['url'];
    private function context(string $id): array
    {
        $cookie=config('Cookie');$cookie->domain='';$cookie->httponly=true;$cookie->samesite='Lax';if(ENVIRONMENT==='production')$cookie->secure=true;
        $snapshot=(new MemberSnapshot())->read();
        foreach($snapshot['bookings']??[] as $b)if($b['id']===$id&&$b['userId']===$snapshot['user']['id'])return [$snapshot,$b];
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    private function authorizedPost(): bool
    {
        $csrf=(string)session()->get('payment_csrf');$given=(string)$this->request->getPost('payment_csrf');
        $origin=$this->request->getHeaderLine('Origin');$p=parse_url(config('App')->baseURL);$expected=($p['scheme']??'https').'://'.($p['host']??'').(isset($p['port'])?':'.$p['port']:'');
        return $csrf!==''&&hash_equals($csrf,$given)&&($origin===''||$origin===$expected);
    }
    public function show(string $id)
    {
        try{if($this->useDoku($id))return $this->dokuShow($id);}catch(\Throwable){return $this->response->setStatusCode(503)->setBody('Payment storage unavailable.');}
        $this->response->setHeader('Cache-Control','no-store')->setHeader('Referrer-Policy','same-origin');
        if(!session()->get('member_token'))return redirect()->to(base_url('login?returnTo=member'));
        try{[$snapshot,$booking]=$this->context($id);}catch(\CodeIgniter\Exceptions\PageNotFoundException $e){throw $e;}catch(\Throwable $e){return $this->response->setStatusCode(503)->setBody('Data pemesanan belum tersedia. Silakan masuk ulang atau hubungi support@heyroom.id.');}
        $record=(new PaymentStore())->transact($id,fn(&$r)=>$r);
        if($record&&$record['userId']!==$snapshot['user']['id'])throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $csrf=session()->get('payment_csrf');if(!$csrf){$csrf=bin2hex(random_bytes(32));session()->set('payment_csrf',$csrf);}
        $api=Ipaymu::configured();$eligible=PaymentStore::eligible($booking,$snapshot['payments']??[],$api->mode()==='sandbox');
        // Resume only the retained, validated provider session; never issue another checkout.
        if($api->enabled()&&$eligible&&$record&&$record['mode']===$api->mode()&&(int)$record['amount']===(int)$booking['total']){
            $record=(new PaymentStore())->transact($id,function(&$r)use($api){
                if(($r['status']??'')==='creating'&&($r['failureCode']??'')==='invalid-checkout'&&!empty($r['providerRespondedAt'])&&!empty($r['sessionId'])&&$api->checkoutUrl($r['url']??'')&&parse_url($r['url'],PHP_URL_FRAGMENT)==='/'.$r['sessionId']){
                    $r['status']='pending';unset($r['failureCode']);$r['checkoutRecoveredAt']=gmdate('c');
                }
                return $r;
            });
        }
        $checkoutUrl=$api->enabled()&&$eligible&&$record&&$record['status']==='pending'&&$record['mode']===$api->mode()&&(int)$record['amount']===(int)$booking['total']&&$api->checkoutUrl($record['url']??'')?$record['url']:null;
        return view('pages/payment',['cms'=>(new PublishedContent())->snapshot()['modules'],'booking'=>$booking,'record'=>$record,'enabled'=>Ipaymu::configured()->enabled(),'mode'=>Ipaymu::configured()->mode(),'eligible'=>PaymentStore::eligible($booking,$snapshot['payments']??[],$api->mode()==='sandbox'),'configurationIssue'=>$api->configurationIssue(),'bookingStatus'=>$booking['status'],'checkoutUrl'=>$checkoutUrl,'paymentCsrf'=>$csrf,'message'=>session()->getFlashdata('payment_message')]);
    }
    public function start(string $id)
    {
        try{if($this->useDoku($id))return $this->dokuStart($id);}catch(\Throwable){return $this->response->setStatusCode(503)->setBody('Payment storage unavailable.');}
        if(!$this->authorizedPost())return $this->response->setStatusCode(403)->setBody('Forbidden');
        try{
            [$snapshot,$booking]=$this->context($id);$api=Ipaymu::configured();
            if(!$api->enabled())throw new \RuntimeException($api->configurationIssue());
            if(!PaymentStore::eligible($booking,$snapshot['payments']??[],$api->mode()==='sandbox')||$this->request->getPost('consent')!=='yes')throw new \RuntimeException('unavailable');
            $store=new PaymentStore();$notifyToken=bin2hex(random_bytes(32));
            $created=$store->transact($id,function(&$r)use($booking,$snapshot,$notifyToken,$api){
                $history=[];
                if($r!==null){
                    if(($r['provider']??'ipaymu')!=='ipaymu'||$r['userId']!==$snapshot['user']['id']||$r['amount']!==(int)$booking['total']||$r['mode']!==$api->mode())throw new \RuntimeException('payment-changed');
                    if(!PaymentStore::retryableRejection($r))return false;
                    $history=$r['previousAttempts']??[];$old=$r;unset($old['previousAttempts']);$history[]=$old;
                }
                $r=['bookingId'=>$booking['id'],'userId'=>$snapshot['user']['id'],'amount'=>(int)$booking['total'],'mode'=>$api->mode(),'reference'=>'HR-'.bin2hex(random_bytes(16)),'status'=>'creating','notifyHash'=>hash('sha256',$notifyToken),'createdAt'=>gmdate('c'),'consentedAt'=>gmdate('c'),'termsVersion'=>'2026-11-10','previousAttempts'=>$history];return true;
            });
            if($created){
                $r=$store->transact($id,fn(&$r)=>$r);
                $result=$api->request('payment',['product'=>['HeyRoom · '.$booking['hotelName']],'qty'=>['1'],'price'=>[(string)$r['amount']],'description'=>[$id.' · '.$booking['checkin'].' / '.$booking['checkout']],'returnUrl'=>base_url('payment/'.$id),'cancelUrl'=>base_url('payment/'.$id),'notifyUrl'=>base_url('ipaymu/notify/'.$id.'/'.$notifyToken),'referenceId'=>$r['reference'],'buyerName'=>$booking['contact']['name']??$snapshot['user']['name'],'buyerEmail'=>$booking['contact']['email']??$snapshot['user']['email'],'buyerPhone'=>$booking['contact']['phone']??$snapshot['user']['phone'],'expired'=>1,'feeDirection'=>'MERCHANT']);
                // Persist provider identifiers before validation: a rejected URL does not
                // mean the provider failed to create a checkout session.
                $sessionId=is_string($result['SessionID']??null)?$result['SessionID']:'';
                $url=is_string($result['Url']??null)?$result['Url']:'';
                $valid=$sessionId!==''&&$api->checkoutUrl($url);
                $reference=$r['reference'];
                $store->transact($id,function(&$record)use($sessionId,$url,$valid,$reference){
                    if(($record['reference']??'')!==$reference||($record['status']??'')!=='creating')throw new \RuntimeException('payment-changed');
                    $record['sessionId']=$sessionId;$record['url']=$url;
                    $record['providerRespondedAt']=gmdate('c');
                    if($valid)$record['status']='pending';
                    else $record['failureCode']='invalid-checkout';
                });
                if(!$valid)throw new \RuntimeException('invalid-checkout');
            }
            $r=$store->transact($id,fn(&$r)=>$r);
            if($r['status']==='pending'&&isset($r['url'])&&$api->checkoutUrl($r['url']))return redirect()->to($r['url'],303);
            throw new \RuntimeException('payment-review-required');
        }catch(\Throwable $e){
            $code=$e->getMessage();
            if($code==='ipaymu-api-401'&&($created??false)){
                $failure=$api->failureDetails();
                $store->transact($id,function(&$record)use($r,$failure){
                    if(($record['reference']??'')===($r['reference']??'')&&($record['status']??'')==='creating'&&empty($record['sessionId'])&&empty($record['transactionId'])){
                        $record['status']='failed';$record['failureCode']='ipaymu-api-401';$record['providerFailure']=$failure;$record['rejectedAt']=gmdate('c');
                    }
                });
            }

            if(!preg_match('/^(ipaymu-(disabled|invalid-mode|invalid-va|missing-key|api-[0-9]{1,3})|unavailable|invalid-checkout|payment-review-required|payment-changed)$/',$code))$code='payment-service-unavailable';
            log_message('error','iPaymu checkout {booking}: {code}',['booking'=>$id,'code'=>$code]);
            session()->setFlashdata('payment_message','Pembayaran belum dapat dilanjutkan ('.$code.'). Jika dana sudah terpotong, jangan membayar ulang; hubungi support@heyroom.id. / Payment could not continue. If funds were deducted, contact support before retrying.');
        }
        return redirect()->to(base_url('payment/'.$id),303);
    }
    public function checkAuth(string $id)
    {
        if(!$this->authorizedPost())return $this->response->setStatusCode(403)->setBody('Forbidden');
        try{
            $this->context($id);
            $last=(int)session()->get('ipaymu_auth_check_at');
            if(time()-$last<30){session()->setFlashdata('payment_message','Tunggu 30 detik sebelum tes ulang. / Wait 30 seconds before testing again.');return redirect()->to(base_url('payment/'.$id),303);}
            session()->set('ipaymu_auth_check_at',time());$api=Ipaymu::configured();$api->checkAuthentication();
            session()->setFlashdata('payment_message','Web API authentication: OK ('.$api->mode().'). Tidak ada pembayaran dibuat atau saldo ditampilkan. / No payment created or balance displayed.');
        }catch(\Throwable $e){
            $code=$e->getMessage();if(!preg_match('/^ipaymu-(api-[0-9]{1,3}|disabled|invalid-mode|invalid-va|missing-key|account-mismatch)$/',$code))$code='web-auth-unavailable';
            $failure=isset($api)?$api->failureDetails():null;
            $details=$failure?' / HTTP '.$failure['httpStatus'].' / API '.$failure['apiStatus'].' / '.$failure['reason']:'';
            session()->setFlashdata('payment_message','Web API authentication: '.$code.$details);
        }
        return redirect()->to(base_url('payment/'.$id),303);
    }
    public function refresh(string $id)
    {
        try{if($this->useDoku($id))return $this->dokuRefresh($id);}catch(\Throwable){return $this->response->setStatusCode(503)->setBody('Payment storage unavailable.');}
        if(!$this->authorizedPost())return $this->response->setStatusCode(403)->setBody('Forbidden');
        try{[$s,$b]=$this->context($id);$api=Ipaymu::configured();$store=new PaymentStore();$r=$store->transact($id,fn(&$r)=>$r);
            if($r&&$r['userId']===$s['user']['id']&&$r['mode']===$api->mode()&&!empty($r['transactionId'])){$updated=$api->verify($r,$r['transactionId']);$store->transact($id,function(&$r)use($updated){if($r['status']!=='refunded'&&($r['status']!=='paid'||$updated['status']==='refunded'))$r=$updated;});if(filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))\App\Libraries\ReportPaymentDelivery::dispatch($id,$updated);}
            else session()->setFlashdata('payment_message','Menunggu notifikasi terverifikasi iPaymu. Jangan membayar ulang jika dana sudah terpotong. / Waiting for a verified iPaymu notification. Do not pay twice.');
        }catch(\Throwable $e){session()->setFlashdata('payment_message','Status belum dapat diverifikasi. Coba lagi atau hubungi support. / Unable to verify status. Retry or contact support.');}
        return redirect()->to(base_url('payment/'.$id),303);
    }
    public function notify(string $id,string $token)
    {
        $this->response->setHeader('Cache-Control','no-store');
        try{
            if(strlen($this->request->getBody())>64000)return $this->response->setStatusCode(413)->setJSON(['error'=>'too-large']);
            $form=!str_contains(strtolower($this->request->getHeaderLine('Content-Type')),'application/json');
            if($form)parse_str($this->request->getBody(),$data);else $data=json_decode($this->request->getBody(),true,32,JSON_THROW_ON_ERROR);
            if(!is_array($data))throw new \InvalidArgumentException();
            $store=new PaymentStore();$r=$store->transact($id,fn(&$r)=>$r);$api=Ipaymu::configured();
            if(!$r||($r['provider']??'ipaymu')!=='ipaymu'||!hash_equals($r['notifyHash'],hash('sha256',$token))||$r['mode']!==$api->mode()||!$api->validCallback($data,$this->request->getHeaderLine('X-Signature')?:($data['signature']??''),$form))return $this->response->setStatusCode(401)->setJSON(['error'=>'invalid-notification']);
            if(empty($r['sessionId']))return $this->response->setStatusCode(503)->setJSON(['error'=>'retry-later']);
            $updated=$api->verify($r,(string)($data['trx_id']??''));
            $store->transact($id,function(&$r)use($updated){if($r['status']!=='refunded'&&($r['status']!=='paid'||$updated['status']==='refunded'))$r=$updated;});
            if(filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))\App\Libraries\ReportPaymentDelivery::dispatch($id,$updated);
            return $this->response->setJSON(['status'=>'OK']);
        }catch(\InvalidArgumentException|\JsonException $e){return $this->response->setStatusCode(400)->setJSON(['error'=>'invalid-notification']);}
        catch(\Throwable $e){return $this->response->setStatusCode(503)->setJSON(['error'=>'verification-unavailable']);}
    }
}






