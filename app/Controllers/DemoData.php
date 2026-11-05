<?php
namespace App\Controllers;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
/** Public browser demo fixtures only. Never add production or private data. */
class DemoData extends BaseController
{
    private const FILES = [
        'hotels', 'promos', 'hero-slides', 'hotel-partners', 'partner-content',
        'auth-config', 'members', 'member-bookings', 'loyalty', 'property-applications',
    ];
    public function show(string $name): ResponseInterface
    {
        if (!in_array($name, self::FILES, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if(in_array($name,['members','member-bookings','property-applications','loyalty','auth-config'],true)) {throw PageNotFoundException::forPageNotFound();}
        $snapshot=(new \App\Libraries\PublishedContent())->snapshot();
        $data=$snapshot['modules'][$name]??json_decode(file_get_contents(APPPATH.'Data/'.$name.'.json'),true,512,JSON_THROW_ON_ERROR);
        if($name==='hotels') {$data=(new \App\Libraries\PublishedContent())->catalog($data);}
        if($name==='promos') {$data=array_values(array_filter($data,fn($p)=>$p['active']??false));usort($data,fn($a,$b)=>($a['sortOrder']??0)<=>($b['sortOrder']??0));}
        $this->response->setHeader('X-HeyRoom-Content',$snapshot['source']);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')->setJSON($data);
    }
}
