<?php
namespace App\Libraries;
/** Read-only public content. No administrator session or secret crosses domains. */
class PublishedContent
{
    public function snapshot(): array
    {
        $config=config('PublishedContent');
        $base=rtrim($config->baseURL,'/').'/';
        $parts=parse_url($base);
        if(!in_array($parts['scheme']??'', ['http','https'],true)||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])) {
            return ['modules'=>[],'source'=>'fallback'];
        }
        $key='heyroom_content_'.sha1($base);
        $cache=cache();
        $cached=$cache->get($key);
        if(is_array($cached)) {return ['source'=>'cache']+$cached;}
        try {
            $response=service('curlrequest')->get($base.'api/v1/site',[
                'timeout'=>max(1,$config->timeoutSeconds),'connect_timeout'=>1,
                'http_errors'=>false,'allow_redirects'=>false,'headers'=>['Accept'=>'application/json'],
            ]);
            if($response->getStatusCode()!==200) {throw new \RuntimeException('Content API unavailable');}
            $body=$response->getBody();
            if(strlen($body)>4000000) {throw new \RuntimeException('Content response too large');}
            $value=json_decode($body,true,64,JSON_THROW_ON_ERROR);
            if(!isset($value['modules'])||!is_array($value['modules'])) {throw new \RuntimeException('Invalid content response');}
            $modules=array_intersect_key($value['modules'],array_flip([
                'hotels','hero-slides','promos','destinations','hotel-partners','translations',
                'terms-content','contact-content','faq-content','refund-content','pages','partner-content','booking-settings','navigation','site-settings','availability',
            ]));
            $data=['modules'=>$modules,'revisions'=>$value['revisions']??[]];
            if($config->cacheSeconds>0) {$cache->save($key,$data,$config->cacheSeconds);}
            $cache->save($key.'_last',$data,2592000);
            return ['source'=>'live']+$data;
        }catch(\Throwable $e) {
            $last=$cache->get($key.'_last');
            return is_array($last)?['source'=>'stale']+$last:['modules'=>[],'source'=>'fallback'];
        }
    }
    public function catalog(array $hotels): array
    {
        $hotels=array_values(array_filter($hotels,fn($h)=>is_array($h)&&($h['active']??true)));
        usort($hotels,fn($a,$b)=>($a['sortOrder']??0)<=>($b['sortOrder']??0));
        foreach($hotels as &$hotel) {
            $hotel['roomTypes']=array_values(array_filter($hotel['roomTypes']??[],fn($r)=>$r['active']??true));
        }
        return $hotels;
    }
}


