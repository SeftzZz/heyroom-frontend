<?php
namespace App\Libraries\Runtime;
require_once __DIR__.'/Schema.php';
use PDO;
final class Connection
{
    public static function open(string $path,string $scope,bool $ready=true): PDO
    {
        $real=realpath($path);if(!$real||is_link($path)||!is_file($real)||(fileperms($real)&0077)!==0)throw new \RuntimeException('private-runtime-connection-file-required');
        foreach(['ROOTPATH','FCPATH'] as $k)if(defined($k)&&str_starts_with($real,rtrim(realpath(constant($k))?:constant($k),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))throw new \RuntimeException('runtime-connection-must-be-outside-webroot');
        if(defined('ROOTPATH')){$webroots=dirname(rtrim(realpath(ROOTPATH)?:ROOTPATH,DIRECTORY_SEPARATOR));if(str_starts_with($real,$webroots.DIRECTORY_SEPARATOR))throw new \RuntimeException('runtime-connection-must-be-outside-webroots');}
        $c=json_decode(file_get_contents($real),true,16,JSON_THROW_ON_ERROR);
        if(($c['purpose']??'')!=='heyroom-runtime'||($c['scope']??'')!==$scope||!is_string($c['dsn']??null)||!str_starts_with($c['dsn'],'mysql:')||!is_string($c['user']??null)||!is_string($c['password']??null))throw new \RuntimeException('runtime-connection-scope-invalid');
        try{$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);$db->exec("SET NAMES utf8mb4 COLLATE utf8mb4_bin");$db->exec("SET time_zone = '+00:00'");$name=$db->query('SELECT DATABASE()')->fetchColumn();if(!is_string($name)||!preg_match('/^[A-Za-z0-9_]+_production$/D',$name))throw new \RuntimeException('runtime-production-database-required');if($ready)Schema::state($db,$scope);return $db;}catch(\PDOException $e){$state=preg_replace('/[^A-Za-z0-9]/','',(string)$e->getCode());$number=(int)($e->errorInfo[1]??0);throw new \RuntimeException('runtime-mysql-unavailable-'.$state.'-'.$number);}
    }
}
