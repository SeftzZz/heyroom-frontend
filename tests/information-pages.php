<?php
/** Render the real PHP view with a minimal view context for content/escaping checks. */
$backend=getenv('HEYROOM_BACKEND_PATH')?:dirname(__DIR__,2).'/heyroom-backend';
function esc($text,$context='html'){return htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function base_url($path=''){return 'https://heyroom.id/'.$path;}
class ViewHarness {
 function extend($name){return '';}
 function section($name){return '';}
 function endSection(){return '';}
 function include($name){return '<header>HeyRoom</header>';}
 function render($content,$informationType){$cms=[];ob_start();include dirname(__DIR__).'/app/Views/pages/information.php';return ob_get_clean();}
}
foreach(['terms'=>'terms-content','contact'=>'contact-content'] as $type=>$module){
 $content=json_decode(file_get_contents($backend.'/app/Data/cms/'.$module.'.json'),true,512,JSON_THROW_ON_ERROR);
 $html=(new ViewHarness())->render($content,$type);
 foreach(['data-page-lang="id"','data-page-lang="en"','rel="canonical"'] as $marker)if(!str_contains($html,$marker))throw new RuntimeException('Missing '.$marker);
 if($type==='contact'){foreach(['support@heyroom.id','tel:+6287747560066','https://wa.me/6287747560066','16128','Jalan Sancang'] as $marker)if(!str_contains($html,$marker))throw new RuntimeException('Missing '.$marker);}
 else if(!str_contains($html,'Menunggu konfirmasi'))throw new RuntimeException('Terms missing');
 $content['title']['id']='<script>alert(1)</script>';
 if(str_contains((new ViewHarness())->render($content,$type),'<script>alert(1)</script>'))throw new RuntimeException('Unescaped title');
}
$routes=file_get_contents(dirname(__DIR__).'/app/Config/Routes.php');
foreach(['terms','contact','terms-and-conditions','contact-us'] as $path)if(!str_contains($routes,"'".$path."'"))throw new RuntimeException('Missing route '.$path);
echo "Passed information views: bilingual content, aliases, canonical links, contacts and escaped output.\n";
