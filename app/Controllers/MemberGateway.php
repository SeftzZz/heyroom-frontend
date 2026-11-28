<?php
namespace App\Controllers;
class MemberGateway extends BaseController
{
    public function handle(string $action='snapshot')
    {
        $this->response->setHeader('Cache-Control','no-store')->setHeader('X-Content-Type-Options','nosniff');
        $cookie=config('Cookie');$cookie->domain='';$cookie->httponly=true;$cookie->samesite='Lax';if(ENVIRONMENT==='production'&&str_starts_with(config('App')->baseURL,'https://'))$cookie->secure=true;
        $session=session();$csrf=$session->get('member_csrf');
        if(!$csrf){$csrf=bin2hex(random_bytes(32));$session->set('member_csrf',$csrf);}
        $actions=['snapshot','login','register','logout','profile','booking','application'];
        if(!in_array($action,$actions,true))return $this->response->setStatusCode(404)->setJSON(['error'=>'not-found']);
        if($action!=='snapshot'&&($this->request->getMethod()!=='POST'||!hash_equals($csrf,$this->request->getHeaderLine('X-HeyRoom-CSRF'))))return $this->response->setStatusCode(403)->setJSON(['error'=>'csrf-failed']);
        $origin=$this->request->getHeaderLine('Origin');$base=parse_url(config('App')->baseURL);
        $expected=($base['scheme']??'https').'://'.($base['host']??'').(isset($base['port'])?':'.$base['port']:'');
        if($origin!==''&&$origin!==$expected)return $this->response->setStatusCode(403)->setJSON(['error'=>'origin-denied']);
        $key=config('MemberSync')->sharedKey;
        if(strlen($key)<64)return $this->response->setStatusCode(503)->setJSON(['error'=>'sync-not-configured']);
        try {
            $raw=(string)$this->request->getBody();if(strlen($raw)>40000)return $this->response->setStatusCode(413)->setJSON(['error'=>'request-too-large']);
            $input=$raw!==''?json_decode($raw,true,32,JSON_THROW_ON_ERROR):[];
            if(!is_array($input))throw new \InvalidArgumentException();
            $input['_client']=hash_hmac('sha256',$this->request->getIPAddress(),$key);
            $body=json_encode($input,JSON_THROW_ON_ERROR);$time=(string)time();$nonce=bin2hex(random_bytes(16));
            $url=rtrim(config('PublishedContent')->baseURL,'/').'/';$parts=parse_url($url);
            if(!in_array($parts['scheme']??'',ENVIRONMENT==='production'?['https']:['http','https'],true)||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment']))throw new \RuntimeException();
            $response=service('curlrequest')->post($url.'api/v1/member/'.$action,[
                'body'=>$body,'timeout'=>10,'connect_timeout'=>3,'allow_redirects'=>false,'http_errors'=>false,
                'headers'=>['Content-Type'=>'application/json','Accept'=>'application/json','X-HeyRoom-Time'=>$time,'X-HeyRoom-Nonce'=>$nonce,'X-HeyRoom-Signature'=>hash_hmac('sha256',$action."\n".$time."\n".$nonce."\n".$body,$key),'X-HeyRoom-Member'=>(string)$session->get('member_token')],
            ]);
            $data=json_decode($response->getBody(),true,64,JSON_THROW_ON_ERROR);$status=$response->getStatusCode();
            if(in_array($action,['register','login'],true)&&$status===200){
                $session->regenerate(true);$session->set('member_token',$data['token']);unset($data['token']);
            }
            if($action==='logout'&&$status===200||$status===401){$session->remove('member_token');$session->regenerate(true);}
            if($action==='snapshot'){
                $data['csrf']=$csrf;
                if(!empty($data['user']['id']))foreach($data['bookings']??[] as $booking){
                    $record=(new \App\Libraries\PaymentStore())->transact($booking['id'],fn(&$r)=>$r);
                    if($record&&$record['userId']===$data['user']['id']&&!array_filter($data['payments']??[],static fn($p)=>($p['bookingId']??'')===$record['bookingId']&&($p['reference']??'')===$record['reference']))$data['payments'][]=['id'=>$record['reference'],'bookingId'=>$booking['id'],'provider'=>'iPaymu','reference'=>$record['reference'],'amount'=>$record['amount'],'status'=>($record['mode']==='sandbox'?'sandbox-':'').$record['status'],'recordedAt'=>$record['verifiedAt']??$record['createdAt']];
                }
            }
            return $this->response->setStatusCode($status)->setJSON($data);
        }catch(\JsonException|\InvalidArgumentException $e){log_message('error','Gateway JSON: {message}',['message'=>$e->getMessage()]);return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid-input']);}
        catch(\Throwable $e){return $this->response->setStatusCode(503)->setJSON(['error'=>'service-unavailable']);}
    }
}


