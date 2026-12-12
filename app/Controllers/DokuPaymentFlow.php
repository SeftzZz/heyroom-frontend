<?php
namespace App\Controllers;
require_once __DIR__.'/../Libraries/Doku.php';

/** Shared booking ownership, CSRF and durable PaymentStore with the existing checkout. */
trait DokuPaymentFlow
{
    private function useDoku(string $id): bool
    {
        $record=(new \App\Libraries\PaymentStore())->transact($id,static fn(&$r)=>$r);
        // A retained attempt pins its provider even after the default changes.
        return $record!==null?($record['provider']??'ipaymu')==='doku':env('payments.provider','ipaymu')==='doku';
    }
    private function dokuShow(string $id)
    {
        $this->response->setHeader('Cache-Control','no-store')->setHeader('Referrer-Policy','same-origin');
        if(!session()->get('member_token'))return redirect()->to(base_url('login?returnTo=member'));
        try{
            [$snapshot,$booking]=$this->context($id);
            $record=(new \App\Libraries\PaymentStore())->transact($id,static fn(&$r)=>$r);
            if($record&&$record['userId']!==$snapshot['user']['id'])throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            $csrf=session()->get('payment_csrf');if(!$csrf){$csrf=bin2hex(random_bytes(32));session()->set('payment_csrf',$csrf);}
            $api=\App\Libraries\Doku::configured();
            $eligible=\App\Libraries\PaymentStore::eligible($booking,$snapshot['payments']??[]);
            $same=$record&&($record['provider']??'')==='doku'&&($record['mode']??'')===$api->mode()&&($record['clientId']??'')===$api->clientId()&&($record['amount']??null)===(int)$booking['total'];
            $url=$same&&$eligible&&$api->enabled()&&$record['status']==='pending'&&$api->checkoutUrl($record['url']??'')?$record['url']:null;
            return view('pages/payment',['cms'=>(new \App\Libraries\PublishedContent())->snapshot()['modules'],'booking'=>$booking,'record'=>$record,'enabled'=>$api->enabled(),'mode'=>$api->mode(),'eligible'=>$eligible,'configurationIssue'=>$api->configurationIssue(),'bookingStatus'=>$booking['status'],'checkoutUrl'=>$url,'paymentCsrf'=>$csrf,'message'=>session()->getFlashdata('payment_message'),'providerLabel'=>'DOKU']);
        }catch(\CodeIgniter\Exceptions\PageNotFoundException $e){throw $e;}
        catch(\Throwable){return $this->response->setStatusCode(503)->setBody('Data pembayaran belum tersedia. Silakan coba lagi atau hubungi bantuan.');}
    }
    private function dokuStart(string $id)
    {
        if(!$this->authorizedPost())return $this->response->setStatusCode(403)->setBody('Forbidden');
        try{
            [$snapshot,$booking]=$this->context($id);$api=\App\Libraries\Doku::configured();
            if(!$api->enabled()||!\App\Libraries\PaymentStore::eligible($booking,$snapshot['payments']??[])||$this->request->getPost('consent')!=='yes')throw new \RuntimeException('checkout-unavailable');
            $amount=\App\Libraries\Doku::money((int)$booking['total']);
            if($amount===null||($booking['currency']??'IDR')!=='IDR')throw new \RuntimeException('invalid-amount');
            $store=new \App\Libraries\PaymentStore();
            $created=$store->transact($id,static function(&$r)use($booking,$snapshot,$api,$amount){
                if($r!==null){
                    if(($r['provider']??'ipaymu')!=='doku'||$r['userId']!==$snapshot['user']['id']||$r['amount']!==$amount||$r['mode']!==$api->mode()||$r['clientId']!==$api->clientId())throw new \RuntimeException('payment-changed');
                    return false;
                }
                $r=['provider'=>'doku','bookingId'=>$booking['id'],'userId'=>$snapshot['user']['id'],'amount'=>$amount,'currency'=>'IDR','mode'=>$api->mode(),'clientId'=>$api->clientId(),'reference'=>'HRD'.strtoupper(bin2hex(random_bytes(12))),'requestId'=>bin2hex(random_bytes(16)),'status'=>'creating','createdAt'=>gmdate(DATE_ATOM),'consentedAt'=>gmdate(DATE_ATOM),'termsVersion'=>'2026-11-10','previousAttempts'=>[]];
                return true;
            });
            $record=$store->transact($id,static fn(&$r)=>$r);
            if($created){
                // One outbound attempt only. An ambiguous timeout is never automatically retried.
                $reply=$api->checkout($record,$booking,$snapshot['user'],base_url('payment/'.$id),base_url('doku/notify'));
                $reference=$record['reference'];
                $store->transact($id,static function(&$r)use($reply,$reference){
                    if(($r['reference']??'')!==$reference||($r['provider']??'')!=='doku')throw new \RuntimeException('payment-changed');
                    foreach($reply as $key=>$value)$r[$key]=$value;
                    $r['providerRespondedAt']=gmdate(DATE_ATOM);
                    // A fast authentic callback may already have marked this attempt paid.
                    if($r['status']==='creating')$r['status']='pending';
                });
            }
            $record=$store->transact($id,static fn(&$r)=>$r);
            if($record['status']==='pending'&&$api->checkoutUrl($record['url']??'')){
                $destination = empty($record['paymentMethods']) ? $record['url'] : base_url('payment/'.$id);
                return redirect()->to($destination,303);
            }
            throw new \RuntimeException('payment-review-required');
        }catch(\Throwable){
            session()->setFlashdata('payment_message','Pembayaran belum dapat dilanjutkan. Jika dana sudah terpotong, jangan membayar ulang; hubungi bantuan.');
        }
        return redirect()->to(base_url('payment/'.$id),303);
    }
    private function dokuRefresh(string $id)
    {
        if(!$this->authorizedPost())return $this->response->setStatusCode(403)->setBody('Forbidden');
        try{
            [$snapshot,$booking]=$this->context($id);$api=\App\Libraries\Doku::configured();$store=new \App\Libraries\PaymentStore();
            $record=$store->transact($id,static fn(&$r)=>$r);
            if(!$record||$record['userId']!==$snapshot['user']['id']||($record['provider']??'')!=='doku'||$record['amount']!==(int)$booking['total']||$record['mode']!==$api->mode()||$record['clientId']!==$api->clientId())throw new \RuntimeException('payment-mismatch');
            // DOKU documents a minimum delay of 60 seconds for Check Status.
            $last=max(strtotime($record['createdAt'])?:time(),strtotime($record['statusRequestedAt']??'')?:0);
            if(time()-$last<60){session()->setFlashdata('payment_message','Tunggu 60 detik sebelum memeriksa status kembali.');return redirect()->to(base_url('payment/'.$id),303);}
            $reference=$record['reference'];
            $allowed=$store->transact($id,static function(&$r)use($reference){
                if(($r['reference']??'')!==$reference)throw new \RuntimeException('payment-changed');
                if(time()-(strtotime($r['statusRequestedAt']??'')?:0)<60)return false;
                $r['statusRequestedAt']=gmdate(DATE_ATOM);return true;
            });
            if(!$allowed)throw new \RuntimeException('rate-limited');
            $updated=$api->verify($record);
            $store->transact($id,static function(&$r)use($api,$updated,$reference){
                if(($r['reference']??'')!==$reference)throw new \RuntimeException('payment-changed');
                // Merge monotonic status into the current row, not a stale copy of the row.
                if(($r['status']??'')!=='paid'||$updated['status']==='paid'){
                    foreach(['status','verifiedAt','verificationSource','providerStatus','providerCheckedAt','refundReviewRequired'] as $key)if(isset($updated[$key]))$r[$key]=$updated[$key];
                }
            });
            $current=$store->transact($id,static fn(&$r)=>$r);
            if(filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))\App\Libraries\ReportPaymentDelivery::dispatch($id,$current);
        }catch(\Throwable){session()->setFlashdata('payment_message','Status belum dapat diperiksa. Jika dana sudah terpotong, jangan membayar ulang.');}
        return redirect()->to(base_url('payment/'.$id),303);
    }
    public function dokuNotify()
    {
        $this->response->setHeader('Cache-Control','no-store');
        try{
            $body=$this->request->getBody();if(strlen($body)>64000)return $this->response->setStatusCode(413)->setJSON(['error'=>'too-large']);
            $headers=[];foreach(['Client-Id','Request-Id','Request-Timestamp','Signature'] as $key)$headers[$key]=$this->request->getHeaderLine($key);
            $api=\App\Libraries\Doku::configured();
            $target=parse_url(base_url('doku/notify'),PHP_URL_PATH);
            if(!$api->authentic($target,$body,$headers))return $this->response->setStatusCode(401)->setJSON(['error'=>'invalid-notification']);
            $value=json_decode($body,true,32,JSON_THROW_ON_ERROR);
            if(!is_array($value))throw new \InvalidArgumentException();
            $invoice=$value['order']['invoice_number']??null;
            if(!is_string($invoice)||!preg_match('/^HRD[A-F0-9]{24}$/D',$invoice))throw new \InvalidArgumentException();
            $store=new \App\Libraries\PaymentStore();$id=null;
            foreach($store->all() as $r)if(($r['provider']??'')==='doku'&&($r['reference']??'')===$invoice){$id=$r['bookingId'];break;}
            if($id===null)return $this->response->setStatusCode(404)->setJSON(['error'=>'unknown-payment']);
            $store->transact($id,static function(&$r)use($api,$value,$invoice,$headers,$body){
                if(($r['reference']??'')!==$invoice)throw new \RuntimeException('payment-changed');
                $r=$api->reconcile($r,$value,'doku-signed-notification');
                $r['lastNotification']=['requestId'=>$headers['Request-Id'],'timestamp'=>$headers['Request-Timestamp'],'bodySha256'=>hash('sha256',$body),'receivedAt'=>gmdate(DATE_ATOM)];
            });
            // The durable paid row is the outbox. The existing worker retries backend delivery.
            // No API request or email/WhatsApp is made before acknowledging this callback.
            return $this->response->setJSON(['status'=>'OK']);
        }catch(\InvalidArgumentException|\JsonException){return $this->response->setStatusCode(400)->setJSON(['error'=>'invalid-notification']);}
        catch(\Throwable){return $this->response->setStatusCode(503)->setJSON(['error'=>'payment-storage-or-verification-unavailable']);}
    }
}
