<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class ConnectMembers extends BaseCommand
{
    protected $group='HeyRoom';protected $name='members:connect';
    protected $description='Pasang shared key server frontend dan backend pada server yang sama, tanpa menampilkan key.';
    public function run(array $params){
        $backend=realpath($params[0]??'');
        if(!$backend||$backend===realpath(ROOTPATH)||!is_file($backend.'/app/Controllers/MemberApi.php')){CLI::error('Gunakan: php spark members:connect /path/heyroom-backend');exit(1);}
        $paths=[ROOTPATH.'.env',$backend.'/.env'];$contents=[];
        foreach($paths as $path){if(!is_file($path)||!is_writable($path)){CLI::error('.env harus tersedia dan dapat ditulis pada kedua aplikasi.');exit(1);}$contents[$path]=file_get_contents($path);}
        self::configure($paths,config('MemberSync')->sharedKey);
        CLI::write('Koneksi member dipasang di kedua .env. Pastikan PHP FPM dapat membaca .env dan menulis writable.','green');
    }
    public static function configure(array $paths,string $key=''): void {
        $contents=[];foreach($paths as $path)$contents[$path]=file_get_contents($path);
        if(strlen($key)<64){preg_match('/^\s*membersync\.sharedKey\s*=\s*[\"\']?([a-f0-9]{64,})/m',$contents[$paths[1]],$match);$key=$match[1]??'';}
        if(strlen($key)<64)$key=bin2hex(random_bytes(32));
        foreach($contents as $path=>$text){
            $backup=$path.'.backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));copy($path,$backup);chmod($backup,0600);
            $line="membersync.sharedKey = '".$key."'";
            $text=preg_match('/^\s*membersync\.sharedKey\s*=/m',$text)?preg_replace('/^\s*membersync\.sharedKey\s*=.*$/m',$line,$text):$text."\n".$line."\n";
            file_put_contents($path,$text,LOCK_EX);chmod($path,0640);
        }
    }
}
