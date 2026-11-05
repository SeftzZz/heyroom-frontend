<?php
require (getenv('HEYROOM_BACKEND_PATH')?:'/workspace/heyroom-backend').'/tests/bootstrap.php';
require __DIR__.'/../app/Commands/ConnectMembers.php';
$dir=sys_get_temp_dir().'/heyroom-connect-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try {
 $a=$dir.'/front.env';$b=$dir.'/back.env';file_put_contents($a,"app.baseURL = 'https://heyroom.id/'\n");file_put_contents($b,"CI_ENVIRONMENT = production\n");
 App\Commands\ConnectMembers::configure([$a,$b]);
 $front=file_get_contents($a);$back=file_get_contents($b);
 if(!preg_match("/membersync.sharedKey = '([a-f0-9]{64})'/",$front,$match)||!str_contains($back,$match[1]))throw new RuntimeException('Key mismatch');
 $key=$match[1];App\Commands\ConnectMembers::configure([$a,$b],$key);
 if(!str_contains(file_get_contents($a),$key)||!str_contains(file_get_contents($b),$key))throw new RuntimeException('Key rotated');
 if(!str_contains(file_get_contents($a),'app.baseURL')||!str_contains(file_get_contents($b),'CI_ENVIRONMENT'))throw new RuntimeException('Unrelated settings removed');
 if(count(glob($dir.'/*.backup-*'))!==4)throw new RuntimeException('Backup missing');
 foreach(glob($dir.'/*.backup-*') as $p)if((fileperms($p)&0777)!==0600)throw new RuntimeException('Backup permissions');
 echo "Passed key setup: shared key, preservation, idempotence and private backups.\n";
} finally {foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
