<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
class CheckRuntimeStorage extends BaseCommand
{
    protected $group='HeyRoom';protected $name='storage:check';protected $description='Periksa backend penyimpanan dan integritas SQL, tanpa API pembayaran/pengiriman.';
    public function run(array $params)
    {
        try{require_once APPPATH.'Libraries/RuntimeStorage.php';CLI::write(json_encode(\App\Libraries\RuntimeStorage::inspect('frontend'),JSON_THROW_ON_ERROR));}catch(\Throwable){CLI::error('Storage check failed; no JSON fallback or provider calls.');exit(1);}
    }
}
