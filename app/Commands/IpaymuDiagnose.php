<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
use App\Libraries\Ipaymu;
/** Local read-only diagnostics: no provider request, no credentials printed. */
class IpaymuDiagnose extends BaseCommand
{
    protected $group='HeyRoom';
    protected $name='ipaymu:diagnose';
    protected $description='Periksa konfigurasi dan catatan checkout tanpa menampilkan kredensial.';
    protected $options=['--check-auth'=>'Test signed authentication without creating a payment.'];
    public function run(array $params)
    {
        $api=Ipaymu::configured();
        CLI::write('Mode: '.$api->mode());
        CLI::write('Configuration: '.($api->configurationIssue()??'OK'));
        CLI::write('Checkout rule: '.($api->mode()==='sandbox'?'pending / confirmed (sandbox test only)':'confirmed only'));
        if(CLI::getOption('check-auth')!==null) {
            try{$api->checkAuthentication();CLI::write('API authentication: OK (no payment created; balance not displayed)','green');}
            catch(\Throwable $e){
                $code=$e->getMessage();
                if(!preg_match('/^(ipaymu-(api-[0-9]{1,3}|disabled|invalid-mode|invalid-va|missing-key|account-mismatch))$/',$code))$code='ipaymu-connection-failed';
                CLI::error('API authentication: '.$code);
                if($code==='ipaymu-api-401')CLI::write('Use the VA and API Key from the same sandbox merchant Integration menu. Configuration OK checks format only.');
            }
        }
        $id=$params[0]??null;if($id===null)return;
        if(!preg_match('/^[A-Za-z0-9-]{1,100}$/',$id)){CLI::error('Invalid booking ID.');return;}
        $path=WRITEPATH.'ipaymu/'.hash('sha256',$id).'.json';
        if(!is_file($path)){CLI::write('Checkout record: not created');return;}
        try {
            $r=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
            CLI::write('Record mode: '.($r['mode']??'unknown'));
            CLI::write('Record status: '.($r['status']??'unknown'));
            CLI::write('Stored checkout URL: '.($api->checkoutUrl($r['url']??'')?'valid':'missing / invalid / different environment'));
            CLI::write('Provider session: '.(empty($r['sessionId'])?'missing':'present'));
            if(($r['failureCode']??'')==='invalid-checkout')CLI::write('Checkout response: received but session or checkout URL failed validation. Provider identifiers retained; do not create another payment.');
            if(($r['status']??'')==='creating')CLI::write('Ambiguous attempt: reconcile with iPaymu before retrying. Do not delete the payment record.');
        }catch(\Throwable $e){CLI::error('Payment record could not be read.');}
        CLI::write('CLI and PHP-FPM may load different environment values; the payment page shows the web configuration code.');
    }
}

