<?php
namespace App\Libraries\Business;
use PDO;
use RuntimeException;
/** Explicit normalized SQL payment store. Provider verification remains the controller's job. */
class PaymentStore extends \App\Libraries\PaymentStore
{
    public function __construct(private PDO $db){$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);}
    private function query(string $sql,array $params=[]): \PDOStatement {$q=$this->db->prepare($sql);$q->execute($params);return $q;}
    private function read(?array $intent,array $booking): ?array {
        if(!$intent||$intent['current_attempt_id']===null)return null;
        $row=$this->query('SELECT * FROM payment_attempts WHERE id=? AND intent_id=?',[$intent['current_attempt_id'],$intent['id']])->fetch(PDO::FETCH_ASSOC);if(!$row)throw new RuntimeException('broken-payment-head');
        $record=PaymentMapping::record($row,$booking['id'],$booking['member_id']);$history=[];$seen=[(string)$row['id']=>true];
        while($row['previous_attempt_id']!==null){$id=$row['previous_attempt_id'];if(isset($seen[(string)$id])||count($seen)>10000)throw new RuntimeException('cyclic-payment-history');$seen[(string)$id]=true;$row=$this->query('SELECT * FROM payment_attempts WHERE id=? AND intent_id=?',[$id,$intent['id']])->fetch(PDO::FETCH_ASSOC);if(!$row)throw new RuntimeException('broken-payment-history');array_unshift($history,PaymentMapping::record($row,$booking['id'],$booking['member_id']));}
        $record['previousAttempts']=$history;return $record;
    }
    public function transact(string $bookingId,callable $change): mixed {
        if(!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$bookingId))throw new \InvalidArgumentException('invalid-booking');
        $own=!$this->db->inTransaction();$savepoint='business_payment_'.bin2hex(random_bytes(4));if($own)$this->db->beginTransaction();else $this->db->exec('SAVEPOINT '.$savepoint);
        try{
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
            $this->query("SELECT namespace FROM storage_namespaces WHERE namespace IN ('backend','frontend') ORDER BY namespace".$lock)->fetchAll();Guard::check($this->db);
            $booking=$this->query('SELECT * FROM bookings WHERE id=?'.$lock,[$bookingId])->fetch(PDO::FETCH_ASSOC);if(!$booking)throw new RuntimeException('missing-payment-booking');
            $intent=$this->query('SELECT * FROM payment_intents WHERE booking_id=?'.$lock,[$bookingId])->fetch(PDO::FETCH_ASSOC)?:null;
            $old=$this->read($intent,$booking);$record=$old;$result=$change($record);
            if($record!==null&&Values::hash($record)!==Values::hash($old)){
                $allowed=[...array_keys(PaymentMapping::FIELDS),'bookingId','userId','previousAttempts','providerFailure','recoveryEvidence'];if(array_diff(array_keys($record),$allowed))throw new RuntimeException('unsupported-payment-field');
                if(($record['bookingId']??null)!==$bookingId||($record['userId']??null)!==$booking['member_id']||Values::cents($record['amount']??'')!==Values::cents($booking['total']))throw new RuntimeException('payment-owner-or-amount-mismatch');
                if(!in_array($record['mode']??'',['sandbox','production'],true)||!in_array($record['status']??'',['creating','pending','paid','refunded','cancelled','failed','expired'],true)||!preg_match('/^[a-f0-9]{64}$/D',$record['notifyHash']??'')||empty($record['createdAt']))throw new RuntimeException('invalid-payment-record');
                $new=$old===null||($old['reference']??'')!==($record['reference']??'');
                if($new){
                    if($record['status']!=='creating'||Values::cents($record['amount'])<1)throw new RuntimeException('new-attempt-must-be-creating');
                    if($old!==null&&$old['mode']!==$record['mode'])throw new RuntimeException('payment-mode-changed');
                    if(!in_array($booking['status'],$record['mode']==='sandbox'?['pending','confirmed']:['confirmed'],true))throw new RuntimeException('booking-not-payable');
                    if($old!==null&&!parent::retryableRejection($old))throw new RuntimeException('payment-review-required');
                    $history=$old['previousAttempts']??[];if($old!==null)$history[]=array_diff_key($old,['previousAttempts'=>true]);if(Values::hash($history)!==Values::hash($record['previousAttempts']??[]))throw new RuntimeException('payment-history-changed');
                    if(!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$record['reference']??''))throw new RuntimeException('invalid-payment-reference');
                    $manual=$this->query("SELECT COUNT(*) FROM payment_records WHERE booking_id=? AND status IN ('paid','verified-manual') AND (provider<>'ipaymu' OR environment='production')",[$bookingId])->fetchColumn();if((int)$manual>0)throw new RuntimeException('payment-already-recorded');
                    if(!$intent){$this->query('INSERT INTO payment_intents(booking_id,amount,currency,state,idempotency_key) VALUES(?,?,?,?,?)',[$bookingId,Values::money($record['amount']),'IDR','pending','booking:'.hash('sha256',$bookingId)]);$intent=$this->query('SELECT * FROM payment_intents WHERE booking_id=?',[$bookingId])->fetch(PDO::FETCH_ASSOC);}
                    $row=PaymentMapping::row($record,(int)$intent['id'],$intent['current_attempt_id']===null?null:(int)$intent['current_attempt_id']);$cols=array_keys($row);$this->query('INSERT INTO payment_attempts (`'.implode('`,`',$cols).'`) VALUES('.implode(',',array_fill(0,count($cols),'?')).')',array_values($row));$attempt=(int)$this->db->lastInsertId();$this->query('UPDATE payment_intents SET current_attempt_id=? WHERE id=?',[$attempt,$intent['id']]);
                }else{
                    foreach(['bookingId','userId','amount','mode','reference','notifyHash','createdAt','consentedAt','termsVersion','previousAttempts'] as $field)if(Values::hash($record[$field]??null)!==Values::hash($old[$field]??null))throw new RuntimeException('payment-identity-changed');
                    foreach(['sessionId','transactionId'] as $field)if(!empty($old[$field])&&($record[$field]??null)!==$old[$field])throw new RuntimeException('provider-identity-changed');
                    if(($old['status']==='refunded'&&$record['status']!=='refunded')||($old['status']==='paid'&&!in_array($record['status'],['paid','refunded'],true)))throw new RuntimeException('payment-status-regression');
                    $row=PaymentMapping::row($record,(int)$intent['id']);unset($row['previous_attempt_id']);$attempt=(int)$intent['current_attempt_id'];$set=implode(',',array_map(fn($k)=>'`'.$k.'`=?',array_keys($row)));$this->query('UPDATE payment_attempts SET '.$set.' WHERE id=?',[...array_values($row),$attempt]);
                }
                if(in_array($record['status'],['paid','refunded'],true)){
                    if(empty($record['verifiedAt'])||empty($record['transactionId']))throw new RuntimeException('unverified-payment-status');
                    $id='IP-'.substr(hash('sha256',$record['reference']),0,32);$evidence=$this->query('SELECT * FROM payment_records WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
                    if(!$evidence)$this->query('INSERT INTO payment_records(id,booking_id,intent_id,attempt_id,provider,environment,reference,amount,status,recorded_at) VALUES(?,?,?,?,?,?,?,?,?,?)',[$id,$bookingId,$intent['id'],$attempt,'ipaymu',$record['mode'],$record['reference'],Values::money($record['amount']),$record['status'],Values::utc($record['verifiedAt'])]);
                    elseif($evidence['status']!==$record['status'])$this->query('UPDATE payment_records SET status=?,recorded_at=? WHERE id=?',[$record['status'],Values::utc($record['verifiedAt']),$id]);
                }
                $paid=0;$refunded=0;$payments=$this->query('SELECT provider,environment,status,amount FROM payment_records WHERE booking_id=?',[$bookingId])->fetchAll(PDO::FETCH_ASSOC);
                foreach($payments as $p){if($p['provider']==='ipaymu'&&$p['environment']!=='production')continue;if(in_array($p['status'],['paid','verified-manual'],true))$paid+=Values::cents($p['amount']);if($p['status']==='refunded')$refunded+=Values::cents($p['amount']);}
                $state=Values::financialState(Values::cents($booking['total']),$paid,$refunded,in_array($record['status'],['creating','pending'],true));$this->query('UPDATE payment_intents SET state=? WHERE id=?',[$state,$intent['id']]);
            }
            if($own)$this->db->commit();else $this->db->exec('RELEASE SAVEPOINT '.$savepoint);return $result;
        }catch(\Throwable $e){if($this->db->inTransaction()){if($own)$this->db->rollBack();else{$this->db->exec('ROLLBACK TO SAVEPOINT '.$savepoint);$this->db->exec('RELEASE SAVEPOINT '.$savepoint);}}throw $e;}
    }
}
