<?php
// Exercise the production adapter without a running remote API.
define('APPPATH',__DIR__.'/../app/');
require __DIR__.'/../app/Libraries/PublishedContent.php';
$settings=(object)['baseURL'=>'https://partnership.heyroom.id/','cacheSeconds'=>0,'timeoutSeconds'=>3];
$memory=new class {public array $rows=[];function get($key){return $this->rows[$key]??null;}function save($key,$value,$ttl){$this->rows[$key]=$value;}};
$http=new class {public array $payload=[];public int $status=200;function get($url,$options){if($url!=='https://partnership.heyroom.id/api/v1/site')throw new RuntimeException('Wrong API');return new class($this->payload,$this->status){function __construct(private array $payload,private int $status){}function getStatusCode(){return $this->status;}function getBody(){return json_encode($this->payload);}};}};
function config($name){global $settings;return $settings;}
function cache(){global $memory;return $memory;}
function service($name){global $http;return $http;}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$adapter=new App\Libraries\PublishedContent();
$http->status=503;
$memory->rows['heyroom_content_'.sha1($settings->baseURL).'_last']=['modules'=>['hotels'=>[['name'=>'LEGACY DEMO']]]];
$missing=$adapter->snapshot();check($missing['source']==='unavailable'&&$missing['modules']['hotels']===[],'No fixtures or legacy cache on cold failure');
$http->status=200;$http->payload=['modules'=>['hotels'=>[
 ['id'=>100001,'name'=>'The Sahira Hotel Bogor','active'=>true,'city'=>'Kota Bogor','province'=>'Jawa Barat','latitude'=>-6.5749112,'longitude'=>106.7999397,'image'=>'uploads/hotel.jpg','gallery'=>['/uploads/gallery.jpg'],'roomTypes'=>[['id'=>'real','active'=>true,'price'=>450000,'inventory'=>2,'image'=>'/uploads/room.jpg'],['id'=>'hidden','active'=>false]]],
 ['id'=>100008,'active'=>false,'name'=>'Draft hotel'],['id'=>9,'active'=>true,'isDemo'=>true]],'site-settings'=>['notice'=>['id'=>'Hotel, harga, dan promo merupakan data contoh.']],'members'=>[['email'=>'PRIVATE']],'promos'=>[['code'=>'BG','backgroundImage'=>'media/background.webp','showInPopup'=>true]]],'revisions'=>['hotels'=>8]];
$live=$adapter->snapshot();check($live['modules']['promos'][0]['backgroundImage']==='https://partnership.heyroom.id/media/background.webp'&&$live['modules']['promos'][0]['showInPopup']===true,'Published promo background resolves to backend media origin');check(!str_contains($live['modules']['site-settings']['notice']['id'],'contoh'),'Retire legacy seed notice');$hotel=$live['modules']['hotels'][0];
check($live['source']==='live'&&count($live['modules']['hotels'])===1,'Only active published operational hotels');
check($hotel['city']==='Kota Bogor'&&$hotel['latitude']===-6.5749112,'Real location unchanged');
check($hotel['image']==='https://partnership.heyroom.id/uploads/hotel.jpg'&&$hotel['roomTypes'][0]['image']==='https://partnership.heyroom.id/uploads/room.jpg','Backend media origin');
check($hotel['gallery'][0]==='https://partnership.heyroom.id/uploads/gallery.jpg'&&count($hotel['roomTypes'])===1,'Gallery URLs and inactive rooms');
check(!isset($live['modules']['members'])&&$live['revisions']['hotels']===8,'Public module allowlist and revisions');
$http->status=503;check($adapter->snapshot()['modules']['hotels']===$live['modules']['hotels'],'Last verified backend content during outage');
$http->status=200;$http->payload=['modules'=>[]];$removed=$adapter->snapshot();check($removed['modules']['hotels']===[]&&$removed['modules']['hero-slides']['slides']===[],'Unpublished content does not resurrect old records');
$http->status=503;check($adapter->snapshot()['modules']['hotels']===[],'Empty publication remains empty during outage');
$http->status=200;$memory->rows=[];
$http->payload=['modules'=>['hotels'=>[['id'=>1,'name'=>'Report hotel','reportManaged'=>true,'active'=>true,'image'=>'/media/custom.webp','gallery'=>['/media/gallery.webp'],'city'=>'Kuala Lumpur','latitude'=>3.1,'amenities'=>['id'=>['Pool']],'roomTypes'=>[['id'=>'r1','name'=>'Twin','image'=>'/media/twin.webp','gallery'=>['/media/twin2.webp'],'price'=>300000,'periods'=>[['weekend_ro'=>350000]]],['id'=>'r2','name'=>'No photo'],['id'=>'r3','name'=>'Gallery only','image'=>'','gallery'=>['/media/only.webp']]]]]]];
$custom=$adapter->snapshot()['modules']['hotels'][0];check($custom['image']==='https://partnership.heyroom.id/media/custom.webp'&&count($custom['gallery'])===2,'Custom published hotel photos override demo');check($custom['roomTypes'][0]['image']==='https://partnership.heyroom.id/media/twin.webp'&&count($custom['roomTypes'][0]['gallery'])===2,'Custom room photos override demo');check($custom['roomTypes'][1]['image']!==''&&$custom['roomTypes'][2]['image']==='https://partnership.heyroom.id/media/only.webp','Missing photos use demo; gallery-only uses first photo');check($custom['city']==='Kuala Lumpur'&&$custom['amenities']['id']===['Pool']&&$custom['roomTypes'][0]['price']===300000&&$custom['roomTypes'][0]['periods'][0]['weekend_ro']===350000,'Location, facilities and authoritative rates unchanged');
$customPartners=$adapter->snapshot()['modules']['hotel-partners'];check(count($customPartners)===1&&$customPartners[0]['hotelId']===1&&$customPartners[0]['logoIsDemo']===true&&str_starts_with($customPartners[0]['logo'],'assets/hotel-logos/'),'All live hotels get demo logos without claiming demo hotel records');
$http->payload['modules']['hotel-partners']=[['hotelId'=>1,'logo'=>'/media/custom-logo.webp','active'=>false,'isDemo'=>false,'sortOrder'=>8]];
$realLogo=$adapter->snapshot()['modules']['hotel-partners'][0];check($realLogo['logo']==='https://partnership.heyroom.id/media/custom-logo.webp'&&!$realLogo['logoIsDemo']&&!$realLogo['active']&&$realLogo['sortOrder']===8,'Published logo, inactive switch and ordering respected');
$settings->baseURL='file:///etc/';check($adapter->snapshot()['source']==='unavailable','Reject non-HTTP backend URL');
echo "PASS published backend content, inactive/demo filtering, media origin, draft/private isolation, cold failure and stale cache migration\n";

