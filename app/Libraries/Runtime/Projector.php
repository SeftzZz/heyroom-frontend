<?php
namespace App\Libraries\Runtime;
require_once __DIR__.'/Schema.php';
final class Projector
{
    public static function json(mixed $value): string {return \App\Libraries\Sql\DocumentStore::encode($value);}
    public static function build(string $ns,string $key,array $value): array
    {
        $out=['runtime_values'=>[]];foreach(Schema::TABLES as $table)$out[$table]=[];
        $walk=function($v,$path='')use(&$walk,&$out,$ns,$key){$type=is_array($v)?(array_is_list($v)?'array':'object'):(is_null($v)?'null':(is_bool($v)?'boolean':(is_int($v)?'integer':(is_float($v)?'number':'string'))));$out['runtime_values'][]=['namespace'=>$ns,'document_key'=>$key,'path_hash'=>hash('sha256',$path),'json_pointer'=>$path,'value_type'=>$type,'value_json'=>is_array($v)?(array_is_list($v)?'[]':'{}'):self::json($v)];if(is_array($v))foreach($v as $k=>$x)$walk($x,$path.'/'.str_replace(['~','/'],['~0','~1'],(string)$k));};$walk($value);
        $row=function($table,$id,$record,$section='draft',$position=0,$extra=[])use(&$out,$ns,$key){
            $record=is_array($record)?$record:['value'=>$record];$text=static fn($v)=>is_scalar($v)?(string)$v:null;
            $name=$record['name']??$record['title']??$record['hotelName']??$record['metadata']['name']??null;if(is_array($name))$name=$name['id']??$name['en']??null;
            $amount=$record['total']??$record['amount']??$record['discountValue']??$record['price']??null;
            $payload=self::json($record);
            $r=['row_id'=>hash('sha256',self::json([$ns,$key,$table,$section,(string)$id])),'namespace'=>$ns,'document_key'=>$key,'section_name'=>$section,'record_key'=>(string)$id,'position_no'=>$position,'name'=>$text($name),'email'=>$text($record['email']??null),'status'=>$text($record['status']??$record['stage']??null),'booking_id'=>$text($record['bookingId']??($key==='member-bookings'?($record['id']??null):null)),'hotel_id'=>$text($record['hotelId']??null),'member_id'=>$text($record['userId']??null),'reference_no'=>$text($record['reference']??null),'code'=>$text($record['code']??null),'currency'=>$text($record['currency']??null),'amount'=>is_numeric($amount)&&abs((float)$amount)<1e21?number_format((float)$amount,8,'.',''):null,'check_in'=>$text($record['checkin']??null),'check_out'=>$text($record['checkout']??null),'is_active'=>isset($record['active'])?(int)(bool)$record['active']:null,'payload'=>$payload,'content_sha256'=>hash('sha256',$payload)];$out[$table][]=array_replace($r,$extra);
        };
        if($ns==='backend.cms'){
            foreach(['draft'=>$value['draft']??[],'published'=>$value['published']['data']??[]] as $section=>$records){$records=is_array($records)&&array_is_list($records)?$records:[$records];foreach($records as $i=>$record){$id=is_array($record)?($record['id']??$record['code']??$i):$i;$row('runtime_cms_records',$i,$record,$section,$i);if($section!=='draft'||!is_array($record))continue;
                $table=['hotels'=>'runtime_hotels','members'=>'runtime_members','member-bookings'=>'runtime_bookings','promos'=>'runtime_promos','payments'=>'runtime_payments','property-applications'=>'runtime_properties','loyalty'=>'runtime_loyalty'][$key]??null;if($table)$row($table,$i,$record,$section,$i);
                foreach(($key==='hotels'?($record['roomTypes']??[]):($key==='member-bookings'?($record['rooms']??[]):[])) as $n=>$room)$row($key==='hotels'?'runtime_room_types':'runtime_booking_rooms',$i.':'.$n,$room,$section,$n,['hotel_id'=>(string)($record['hotelId']??$record['id']??''),'booking_id'=>$key==='member-bookings'?(string)$record['id']:null]);
            }}
            if($key==='hotels')foreach($value['websiteContent']??[] as $hotelId=>$entry){
                if(isset($entry['draft']))$row('runtime_cms_records','website:'.$hotelId,$entry['draft'],'website-draft',0,['hotel_id'=>(string)$hotelId]);
                if(isset($entry['published']['data']))$row('runtime_cms_records','website:'.$hotelId,$entry['published']['data'],'website-live',0,['hotel_id'=>(string)$hotelId]);
            }
        }elseif($ns==='backend.admins'){foreach($value as $i=>$a)$row('runtime_admins',$i,$a,'current',$i);}
        elseif($ns==='backend.member-auth'){foreach($value['users']??[] as $id=>$a)$row('runtime_credentials',$id,$a,'current',0,['member_id'=>(string)$id]);foreach($value['tokens']??[] as $id=>$a)$row('runtime_tokens',$id,$a,'current',0,['member_id'=>(string)($a['id']??'')]);}
        elseif($ns==='backend.media')$row('runtime_media',$key,$value,'current');
        elseif($ns==='frontend.ipaymu'){$archive=str_starts_with($key,'orphan.');$record=$archive?($value['record']??$value):$value;$history=$record['previousAttempts']??[];foreach([...$history,$record] as $i=>$attempt)$row('runtime_payment_attempts',$i,$attempt,$archive?'archive':'current',$i);}
        return $out;
    }
}
