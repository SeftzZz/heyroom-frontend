<?php
namespace App\Libraries;
/** Shared by HTTP, callbacks and CLI. Explicit paths/injected staging stores remain explicit. */
final class RuntimeStorage
{
    private static $lease=null;
    private static ?\App\Libraries\Runtime\Store $store=null;
    public static function driver(): string {$v=function_exists('env')?(string)env('heyroom.storage','json'):'json';if(!in_array($v,['json','mysql'],true))throw new \RuntimeException('unsupported-heyroom-storage');return $v;}
    public static function maintenance(): bool {return function_exists('env')&&filter_var(env('heyroom.storageMaintenance',false),FILTER_VALIDATE_BOOLEAN);}
    public static function lease(): void
    {
        if(self::maintenance())throw new \RuntimeException('heyroom-storage-maintenance');if(self::$lease)return;
        if(!is_dir(WRITEPATH)&&!mkdir(WRITEPATH,0700,true)&&!is_dir(WRITEPATH))throw new \RuntimeException('storage-gate-unavailable');
        $p=WRITEPATH.'storage-runtime.lock';$h=fopen($p,'c');if(!$h)throw new \RuntimeException('storage-gate-unavailable');
        if(fileowner($p)===0){chown($p,fileowner(WRITEPATH));chgrp($p,filegroup(WRITEPATH));}chmod($p,0600);
        if(!flock($h,LOCK_SH))throw new \RuntimeException('storage-gate-unavailable');self::$lease=$h;
    }
    public static function inspect(string $scope): array
    {
        $info=['scope'=>$scope,'backend'=>self::driver(),'maintenance'=>self::maintenance(),'read_only'=>true,'provider_calls'=>0];
        if($info['backend']==='mysql'){require_once __DIR__.'/Runtime/Connection.php';require_once __DIR__.'/Runtime/Store.php';$db=\App\Libraries\Runtime\Connection::open((string)env('heyroom.storageConnectionFile',''),$scope);$info['integrity']=(new \App\Libraries\Runtime\Store($db,$scope))->verify();}
        return $info;
    }
    public static function store(string $scope): ?\App\Libraries\Runtime\Store
    {
        self::lease();if(self::driver()==='json')return null;
        if(!self::$store){require_once __DIR__.'/Runtime/Connection.php';require_once __DIR__.'/Runtime/Store.php';$p=(string)env('heyroom.storageConnectionFile','');self::$store=new \App\Libraries\Runtime\Store(\App\Libraries\Runtime\Connection::open($p,$scope),$scope);}
        if(self::$store->scope!==$scope)throw new \RuntimeException('runtime-scope-denied');return self::$store;
    }
}
