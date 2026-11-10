<?php
namespace App\Libraries;
class MemberSnapshot
{
    public function read(): array
    {
        $token=(string)session()->get('member_token');$key=config('MemberSync')->sharedKey;
        if($token===''||strlen($key)<64)throw new \RuntimeException('login-required');
        $base=rtrim(config('PublishedContent')->baseURL,'/');$p=parse_url($base);
        if(!in_array($p['scheme']??'',ENVIRONMENT==='production'?['https']:['http','https'],true)||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment']))throw new \RuntimeException('invalid-backend');
        $body='{}';$time=(string)time();$nonce=bin2hex(random_bytes(16));
        $r=service('curlrequest')->post($base.'/api/v1/member/snapshot',['body'=>$body,'timeout'=>10,'connect_timeout'=>3,'allow_redirects'=>false,'http_errors'=>false,'headers'=>['Content-Type'=>'application/json','X-HeyRoom-Time'=>$time,'X-HeyRoom-Nonce'=>$nonce,'X-HeyRoom-Member'=>$token,'X-HeyRoom-Signature'=>hash_hmac('sha256',"snapshot\n".$time."\n".$nonce."\n".$body,$key)]]);
        $d=json_decode($r->getBody(),true,64,JSON_THROW_ON_ERROR);if($r->getStatusCode()!==200||empty($d['user']['id']))throw new \RuntimeException('login-required');return $d;
    }
}
