<?php
namespace App\Libraries;
/** Recover only an explicitly logged authentication rejection, never an unknown timeout. */
class SandboxPaymentRecovery
{
    public function __construct(private PaymentStore $store,private string $logs,private \DateTimeZone $logTimezone) {}
    public function release(string $id,string $reference): void
    {
        $this->store->transact($id,function(&$record)use($id,$reference){
            if(!$record||($record['bookingId']??'')!==$id||($record['reference']??'')!==$reference||($record['mode']??'')!=='sandbox'||($record['status']??'')!=='creating'||!empty($record['sessionId'])||!empty($record['transactionId'])||!empty($record['url']))throw new \RuntimeException('recovery-not-eligible');
            $created=strtotime($record['createdAt']??'');if($created===false)throw new \RuntimeException('invalid-record-time');
            $proof=null;
            foreach(glob(rtrim($this->logs,'/').'/log-*.log')?:[] as $file){
                $handle=fopen($file,'r');if(!$handle)continue;
                try{while(($line=fgets($handle))!==false){
                    if(!preg_match('/^ERROR\s*-\s*(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})(?:\.\d+)?\s*-->\s*iPaymu checkout '.preg_quote($id,'/').': ipaymu-api-401\s*$/',$line,$match))continue;
                    $at=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$match[1],$this->logTimezone);
                    if($at&&$at->getTimestamp()>=$created-2&&$at->getTimestamp()<=time()+300){$proof=['file'=>basename($file),'at'=>$at->setTimezone(new \DateTimeZone('UTC'))->format('c'),'lineHash'=>hash('sha256',$line)];break;}
                }}finally{fclose($handle);}
                if($proof)break;
            }
            if(!$proof)throw new \RuntimeException('matching-auth-rejection-log-not-found');
            $record['status']='failed';$record['failureCode']='ipaymu-api-401';$record['rejectedAt']=$proof['at'];$record['recoveryEvidence']=$proof;$record['recoveredAt']=gmdate('c');
        });
    }
}
