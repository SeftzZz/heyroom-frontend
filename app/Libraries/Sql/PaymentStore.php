<?php
namespace App\Libraries\Sql;
/** Explicit SQL equivalent of PaymentStore::transact; never calls a payment provider. */
class PaymentStore extends \App\Libraries\PaymentStore
{
    public function __construct(private DocumentStore $sql) {}
    public function transact(string $bookingId,callable $change): mixed {
        if(!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$bookingId))throw new \InvalidArgumentException('invalid-booking');
        return $this->sql->locked('frontend.ipaymu',function()use($bookingId,$change){
            $record=$this->sql->read('frontend.ipaymu',$bookingId);$result=$change($record);
            if($record!==null)$this->sql->write('frontend.ipaymu',$bookingId,$record);
            return $result;
        });
    }
}
