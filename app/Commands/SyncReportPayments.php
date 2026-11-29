<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
class SyncReportPayments extends BaseCommand
{
    protected $group='HeyRoom';protected $name='ipaymu:sync-report';protected $description='Teruskan ulang pembayaran production terverifikasi ke backend, tanpa membuat pembayaran atau mengirim pesan.';
    public function run(array $params){CLI::write(json_encode(\App\Libraries\ReportPaymentDelivery::retry(),JSON_THROW_ON_ERROR));}
}
