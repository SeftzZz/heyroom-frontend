<?php
namespace App\Libraries\Business;
use RuntimeException;
class Values
{
    public static function json(mixed $v): string {return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);}
    public static function canonical(mixed $v): mixed {if(!is_array($v))return $v;if(!array_is_list($v))ksort($v);foreach($v as &$x)$x=self::canonical($x);return $v;}
    public static function hash(mixed $v): string{return hash('sha256',self::json(self::canonical($v)));}
    public static function id(string $kind,string $key): int{return (int)hexdec(substr(hash('sha256',$kind.':'.$key),0,12))+1;}
    public static function integer(mixed $v): int {
        if(is_int($v))return $v;
        if(is_float($v)&&is_finite($v)&&floor($v)===$v&&abs($v)<=9007199254740991)return (int)$v;
        if(is_string($v)&&($n=filter_var($v,FILTER_VALIDATE_INT))!==false)return $n;
        throw new RuntimeException('non-integer-business-value');
    }
    public static function cents(mixed $v): int {
        if(!is_int($v)&&!is_float($v)&&!is_string($v))throw new RuntimeException('invalid-money');
        $s=(string)$v;if(!preg_match('/^(\d{1,16})(?:\.(\d{1,2}))?$/D',$s,$m))throw new RuntimeException('invalid-money');
        return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
    }
    public static function rate(mixed $v): string {if(!is_scalar($v)||!preg_match('/^(\d{1,3})(?:\.(\d{1,4}))?$/D',(string)$v,$m)||(int)$m[1]>100||((int)$m[1]===100&&(int)($m[2]??0)>0))throw new RuntimeException('invalid-tax-precision');return (int)$m[1].'.'.str_pad($m[2]??'',4,'0');}
    public static function money(mixed $v): string {$n=self::cents($v);return intdiv($n,100).'.'.str_pad((string)($n%100),2,'0',STR_PAD_LEFT);}
    public static function integerMoney(mixed $v): int {$n=self::cents($v);if($n%100)throw new RuntimeException('fractional-idr-needs-review');return intdiv($n,100);}
    public static function date(mixed $v): ?string {if($v===null||$v==='')return null;if(!is_string($v))throw new RuntimeException('invalid-date');$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new RuntimeException('invalid-date');return $v;}
    public static function utc(mixed $v): ?string {
        if($v===null||$v==='')return null;
        if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}/D',$v))throw new RuntimeException('invalid-timestamp');
        return (new \DateTimeImmutable($v,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }
    public static function iso(?string $v): ?string {return $v===null?null:(new \DateTimeImmutable($v,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z');}
    public static function text(mixed $v,string $l): string {return is_array($v)?(string)($v[$l]??$v['id']??''):(string)($v??'');}
    public static function time(string $v): string {if(!preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/D',$v,$m)||(int)$m[1]>23||(int)$m[2]>59||(int)($m[3]??0)>59)throw new RuntimeException('invalid-time');return $m[1].':'.$m[2].':'.($m[3]??'00');}
    public static function financialState(int $amount,int $paid,int $refunded,bool $pending): string {
        if($paid+$refunded>$amount)throw new RuntimeException('financial-overlap-needs-review');
        if($refunded>0)return $refunded===$amount?'refunded':'partially-refunded';
        if($paid>0)return $paid===$amount?'paid':'partially-paid';
        return $pending?'pending':'unpaid';
    }
    public static function nullable(mixed $v): mixed {return $v===''?null:$v;}
}
