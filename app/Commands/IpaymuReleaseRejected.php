<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
use App\Libraries\{Ipaymu,PaymentStore,SandboxPaymentRecovery};
class IpaymuReleaseRejected extends BaseCommand
{
    protected $group='HeyRoom';
    protected $name='ipaymu:release-rejected';
    protected $description='Izinkan ulang checkout sandbox setelah penolakan 401 yang terbukti di log; catatan lama disimpan.';
    public function run(array $params)
    {
        [$id,$reference]=array_pad($params,2,null);
        if(!$id||!$reference){CLI::error('Usage: php spark ipaymu:release-rejected BOOKING-ID EXPECTED-REFERENCE');return;}
        try{
            $api=Ipaymu::configured();if($api->mode()!=='sandbox')throw new \RuntimeException('sandbox-only');
            $api->checkAuthentication();
            $recovery=new SandboxPaymentRecovery(new PaymentStore(),WRITEPATH.'logs',new \DateTimeZone(config('App')->appTimezone??'UTC'));
            $recovery->release($id,$reference);
            CLI::write('Sandbox authentication rejection recorded. No payment created and no record deleted. Reopen the payment page to retry.','green');
        }catch(\Throwable $e){
            $code=$e->getMessage();
            if(!preg_match('/^(sandbox-only|recovery-not-eligible|invalid-record-time|matching-auth-rejection-log-not-found|ipaymu-(api-[0-9]{1,3}|disabled|invalid-mode|invalid-va|missing-key|account-mismatch))$/',$code))$code='recovery-unavailable';
            CLI::error('Recovery refused: '.$code);
        }
    }
}
