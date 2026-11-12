<?php
namespace App\Libraries;
class PaymentStore
{
    public function __construct(private ?string $dir=null){$this->dir??=WRITEPATH.'ipaymu';if(!is_dir($this->dir)&&!mkdir($this->dir,0700,true)&&!is_dir($this->dir))throw new \RuntimeException('storage-unavailable');}
    public function transact(string $bookingId,callable $change): mixed
    {
        if(!preg_match('/^[A-Za-z0-9-]{1,100}$/',$bookingId))throw new \InvalidArgumentException('invalid-booking');
        $path=$this->dir.'/'.hash('sha256',$bookingId);$lock=fopen($path.'.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('storage-unavailable');
        try{$record=is_file($path.'.json')?json_decode(file_get_contents($path.'.json'),true,32,JSON_THROW_ON_ERROR):null;$result=$change($record);
            if($record!==null){$tmp=tempnam($this->dir,'.pay-');try{if(file_put_contents($tmp,json_encode($record,JSON_THROW_ON_ERROR))===false)throw new \RuntimeException('storage-unavailable');chmod($tmp,0600);if(!rename($tmp,$path.'.json'))throw new \RuntimeException('storage-unavailable');}finally{if(is_file($tmp))unlink($tmp);}}
            return $result;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function eligible(array $booking,array $payments,bool $sandbox=false): bool
    {
        if(!in_array($booking['status']??'',$sandbox?['confirmed','pending']:['confirmed'],true)||!is_numeric($booking['total']??null)||$booking['total']<1||floor((float)$booking['total'])!==(float)$booking['total'])return false;
        $paid=0;foreach($payments as $p)if(($p['bookingId']??'')===$booking['id']&&in_array($p['status']??'',['verified-manual','paid'],true))$paid+=(float)$p['amount'];
        // Partial manual payments need reconciliation; never charge the full total again.
        return $paid===0;
    }
    public static function retryableRejection(?array $r): bool
    {
        return $r!==null&&($r['status']??'')==='failed'&&($r['failureCode']??'')==='ipaymu-api-401'&&empty($r['sessionId'])&&empty($r['transactionId'])&&empty($r['url']);
    }
}


