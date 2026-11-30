<?php
require __DIR__.'/../app/Libraries/Runtime/Connection.php';
$root=sys_get_temp_dir().'/heyroom-guard-'.bin2hex(random_bytes(6));mkdir($root,0700,true);define('ROOTPATH',$root.'/sites/app/');mkdir(ROOTPATH,0700,true);define('FCPATH',ROOTPATH.'public/');mkdir(FCPATH,0700,true);
$checks=0;function rejects($fn){global $checks;try{$fn();}catch(Throwable){$checks++;return;}throw new RuntimeException('Expected guard rejection');}
try{
 $file=$root.'/connection.json';file_put_contents($file,json_encode(['purpose'=>'heyroom-runtime','scope'=>'frontend','dsn'=>'mysql:host=127.0.0.1;dbname=not-used','user'=>'fixture','password'=>'never-printed']));chmod($file,0600);
 rejects(fn()=>App\Libraries\Runtime\Connection::open($file,'backend',false));
 chmod($file,0644);rejects(fn()=>App\Libraries\Runtime\Connection::open($file,'frontend',false));chmod($file,0600);
 $inside=ROOTPATH.'connection.json';copy($file,$inside);chmod($inside,0600);rejects(fn()=>App\Libraries\Runtime\Connection::open($inside,'frontend',false));
 $link=$root.'/link.json';symlink($file,$link);rejects(fn()=>App\Libraries\Runtime\Connection::open($link,'frontend',false));unlink($link);
 $bad=json_decode(file_get_contents($file),true);$bad['purpose']='heyroom-staging';file_put_contents($file,json_encode($bad));rejects(fn()=>App\Libraries\Runtime\Connection::open($file,'frontend',false));
 echo "PASS $checks private-file, scope, permissions, symlink, webroot and staging/runtime guards; no DB/API connection\n";
}finally{unlink($file);unlink($inside);rmdir(FCPATH);rmdir(ROOTPATH);rmdir($root.'/sites');rmdir($root);}
