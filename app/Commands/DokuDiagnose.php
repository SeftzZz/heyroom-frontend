<?php
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand,CLI};
class DokuDiagnose extends BaseCommand
{
    protected $group='HeyRoom';
    protected $name='doku:diagnose';
    protected $description='Read-only DOKU configuration/storage summary; no provider calls or messages.';
    public function run(array $params)
    {
        try{
            $api=\App\Libraries\Doku::configured();$statuses=[];
            foreach((new \App\Libraries\PaymentStore())->all() as $r)if(($r['provider']??'')==='doku'){$s=$r['status']??'unknown';$statuses[$s]=($statuses[$s]??0)+1;}
            CLI::write(json_encode(['default_provider'=>env('payments.provider','ipaymu'),'mode'=>$api->mode(),'configuration'=>$api->configurationIssue()??'ready','statuses'=>$statuses,'read_only'=>true,'provider_calls'=>0],JSON_THROW_ON_ERROR));
        }catch(\Throwable){CLI::error('Payment storage unavailable; no fallback or provider call.');exit(1);}
    }
}
