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
            return ['modules'=>$this->defaults(),'source'=>'unavailable'];
        }
        $integrated=function_exists('env')&&filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN);
        $key='heyroom_content_backend_v6_'.($integrated?'report_':'cms_').sha1($base);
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
            // Retire the exact legacy seed notices while preserving edited CMS copy.
            $notices=['Hotel, harga, dan promo ditampilkan sebagai data contoh.'=>'Informasi hotel, harga, dan ketersediaan mengikuti data properti.',
                'Hotel, harga, dan promo merupakan data contoh.'=>'Informasi hotel, harga, dan ketersediaan mengikuti data properti.',
                'Hotels, prices, and offers are sample data.'=>'Hotel details, rates and availability follow property data.',
                'Hotels, prices and offers are sample data.'=>'Hotel details, rates and availability follow property data.'];
            foreach(['id','en'] as $language){
                $old=$modules['site-settings']['notice'][$language]??null;
                if(is_string($old)&&isset($notices[$old]))$modules['site-settings']['notice'][$language]=$notices[$old];
                $old=$modules['translations']['homepage'][$language]['demo']??null;
                if(is_string($old)&&isset($notices[$old]))$modules['translations']['homepage'][$language]['demo']=$notices[$old];
            }
            $modules=$this->normalizeAssets($modules,$base);
            $modules['hotels']=$this->catalog($modules['hotels']??[]);if($integrated)$modules['hotels']=array_values(array_filter($modules['hotels'],static fn($h)=>!empty($h['reportManaged'])));
            if((function_exists('env')&&filter_var(env('reportsApi.enabled',false),FILTER_VALIDATE_BOOLEAN))||array_filter($modules['hotels'],static fn($h)=>!empty($h['reportManaged']))){
                $demo=json_decode(file_get_contents(APPPATH.'Data/hotels.json'),true,64,JSON_THROW_ON_ERROR);
                foreach($modules['hotels'] as $i=>&$h){$visual=$demo[$i%count($demo)];
                    if(empty($h['image'])&&empty($h['gallery'])){$h['image']=$visual['image'];$h['gallery']=$visual['gallery']??[];}
                    $h['image']=$h['image']??($h['gallery'][0]??$visual['image']);if($h['image']==='')$h['image']=$h['gallery'][0]??$visual['image'];$h['gallery']=array_values(array_unique(array_merge([$h['image']],$h['gallery']??[])));
                    foreach($h['roomTypes'] as $n=>&$room){$photo=$visual['roomTypes'][$n%count($visual['roomTypes'])];if(empty($room['image'])&&empty($room['gallery'])){$room['image']=$photo['image'];$room['gallery']=$photo['gallery']??[];}$room['image']=$room['image']??($room['gallery'][0]??$photo['image']);if($room['image']==='')$room['image']=$room['gallery'][0]??$photo['image'];$room['gallery']=array_values(array_unique(array_merge([$room['image']],$room['gallery']??[])));}unset($room);
                }unset($h);$visualSlides=json_decode(file_get_contents(APPPATH.'Data/hero-slides.json'),true,32,JSON_THROW_ON_ERROR);
                if(empty($modules['hero-slides']['slides']))$modules['hero-slides']=$visualSlides;else foreach($modules['hero-slides']['slides'] as $i=>&$slide)$slide['image']=$visualSlides['slides'][$i%count($visualSlides['slides'])]['image'];unset($slide);
            }
            if($integrated||array_filter($modules['hotels'],static fn($h)=>!empty($h['reportManaged']))){
                $saved=$modules['hotel-partners']??[];$partners=[];
                foreach($modules['hotels'] as $i=>$h){$match=[];foreach($saved as $p)if(empty($p['isDemo'])&&(!empty($p['reportHotelId'])?($p['reportHotelId']===($h['reportHotelId']??null)):((string)($p['hotelId']??'')===(string)$h['id'])))$match[]=$p;$p=count($match)===1?$match[0]:[];$demo='assets/hotel-logos/hotel-'.($i%8+1).'.svg';$partners[]=['hotelId'=>$h['id'],'reportHotelId'=>$h['reportHotelId']??'','logo'=>!empty($p['logo'])?$p['logo']:$demo,'logoIsDemo'=>empty($p['logo']),'fallbackLogo'=>$demo,'active'=>$p['active']??true,'isDemo'=>false,'sortOrder'=>$p['sortOrder']??$i];}
                usort($partners,static fn($a,$b)=>$a['sortOrder']<=>$b['sortOrder']);$modules['hotel-partners']=$partners;
            }
            $modules=array_replace($this->defaults(),$modules);
            $data=['modules'=>$modules,'revisions'=>$value['revisions']??[]];
            if($config->cacheSeconds>0) {$cache->save($key,$data,$config->cacheSeconds);}
            $cache->save($key.'_last',$data,2592000);
            return ['source'=>'live']+$data;
        }catch(\Throwable $e) {
            if($integrated)return ['modules'=>$this->defaults(),'source'=>'unavailable'];
            $last=$cache->get($key.'_last');
            return is_array($last)?['source'=>'stale']+$last:['modules'=>$this->defaults(),'source'=>'unavailable'];
        }
    }
    private function defaults(): array
    {
        // Missing/unpublished modules never fall back to bundled demo records.
        return ['hotels'=>[],'promos'=>[],'destinations'=>[],'hotel-partners'=>[],
            'availability'=>[],'hero-slides'=>['slides'=>[]],
            'partner-content'=>['statuses'=>[],'services'=>[],'models'=>[],'stages'=>[],'faq'=>[]]];
    }
    private function normalizeAssets(array $value,string $base): array
    {
        foreach($value as $key=>&$entry){
            if(is_array($entry)){
                if($key==='gallery')$entry=array_map(fn($v)=>is_string($v)?$this->asset($v,$base):$v,$entry);
                $entry=$this->normalizeAssets($entry,$base);
            }elseif(is_string($entry)&&in_array($key,['image','backgroundImage','logo','favicon','ogImage','aboutImage','businessIllustration'],true))$entry=$this->asset($entry,$base);
        }
        unset($entry);return $value;
    }
    private function asset(string $path,string $base): string
    {
        if($path===''||preg_match('~^https?://~i',$path))return $path;
        if(str_starts_with($path,'//')||preg_match('~^[a-z][a-z0-9+.-]*:~i',$path))return '';
        if(str_starts_with($path,'/')){$parts=parse_url($base);return $parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'').$path;}
        return $base.$path;
    }
    public function catalog(array $hotels): array
    {
        $hotels=array_values(array_filter($hotels,fn($h)=>is_array($h)&&($h['active']??true)&&empty($h['isDemo'])));
        usort($hotels,fn($a,$b)=>($a['sortOrder']??0)<=>($b['sortOrder']??0));
        foreach($hotels as &$hotel) {
            $hotel['roomTypes']=array_values(array_filter($hotel['roomTypes']??[],fn($r)=>$r['active']??true));
        }
        return $hotels;
    }
}





