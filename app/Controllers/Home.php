<?php
namespace App\Controllers;
use App\Libraries\PublishedContent;
class Home extends BaseController
{
    protected $helpers = ['url'];
    private function page(string $name): string
    {
        $snapshot=(new PublishedContent())->snapshot();
        $cms=$snapshot['modules'];
        if(($cms['pages'][$name==='index'?'home':$name]['active']??true)===false) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->response->setHeader('X-HeyRoom-Content',$snapshot['source'])->setHeader('Cache-Control','no-store');
        return view('pages/'.$name,['cms'=>$cms,'contentSource'=>$snapshot['source']]);
    }
    public function index(): string { return $this->page('index'); }
    public function booking(): string { return $this->page('booking'); }
    public function login(): string { return $this->page('login'); }
    public function register(): string { return $this->page('register'); }
    public function member(): string { return $this->page('member'); }
    public function partners(): string { return $this->page('partners'); }

    public function legal(string $type): string
    {
        if(!in_array($type,['privacy','terms','cancellation'],true)) {throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}
        $snapshot=(new PublishedContent())->snapshot();$cms=$snapshot['modules'];
        if(empty($cms['pages']['legal'][$type])) {throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}
        return view('pages/legal',['cms'=>$cms,'contentSource'=>$snapshot['source'],'legalType'=>$type]);
    }
    public function information(string $module): string
    {
        if(!in_array($module,['terms-content','contact-content','refund-content','faq-content'],true)) {throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}
        $snapshot=(new PublishedContent())->snapshot();$cms=$snapshot['modules'];
        $type=str_replace('-content','',$module);
        $defaults=json_decode(file_get_contents(APPPATH.'Data/information.json'),true,512,JSON_THROW_ON_ERROR);
        $content=$cms[$module]??($defaults[$type]??null);
        // Older published terms describe the previous payment workflow.
        if($module==='terms-content'&&$content&&($content['lastUpdated']??'')<'2026-11-10')$content=$defaults['terms'];
        $cms[$module]=$content;
        if(!$content||($content['active']??false)!==true) {throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}
        $this->response->setHeader('X-HeyRoom-Content',$snapshot['source'])->setHeader('Cache-Control','no-store');
        return view('pages/information',['cms'=>$cms,'content'=>$content,'informationType'=>$type]);
    }
    public function informationAlias(string $type)
    {
        return redirect()->to(base_url($type==='terms'?'terms':($type==='refund'?'refund-policy':'contact')),301);
    }

}


