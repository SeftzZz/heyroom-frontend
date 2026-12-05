<?php
namespace App\Commands;
/** Provider-neutral alias; run either this command or ipaymu:sync-report, not both. */
class SyncPayments extends SyncReportPayments
{
    protected $name='payments:sync-report';
}
