<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
class SyncReportPayments extends BaseCommand
{
    protected $group='HeyRoom';protected $name='ipaymu:sync-report';protected $description='Teruskan ulang pembayaran production terverifikasi ke backend, tanpa membuat pembayaran atau mengirim pesan.';
    protected $options=['--check-storage'=>'Read-only storage/integrity check; no provider API or messages.'];
    public function run(array $params)
    {
        try{if(CLI::getOption('check-storage')!==null){require_once APPPATH.'Libraries/RuntimeStorage.php';$result=\App\Libraries\RuntimeStorage::inspect('frontend');}else $result=\App\Libraries\ReportPaymentDelivery::retry();CLI::write(json_encode($result,JSON_THROW_ON_ERROR));}catch(\Throwable){CLI::error('Worker storage unavailable; no JSON fallback.');exit(1);}
    }
}
