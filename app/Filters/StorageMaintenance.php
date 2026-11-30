<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\{RequestInterface,ResponseInterface};
require_once __DIR__.'/../Libraries/RuntimeStorage.php';
class StorageMaintenance implements FilterInterface
{
    public function before(RequestInterface $request,$arguments=null)
    {
        try{\App\Libraries\RuntimeStorage::lease();}catch(\Throwable){return service('response')->setStatusCode(503)->setHeader('Retry-After','60')->setHeader('Cache-Control','no-store')->setBody('Penyimpanan sedang dalam pemeliharaan. Silakan coba kembali.');}
    }
    public function after(RequestInterface $request,ResponseInterface $response,$arguments=null){}
}
