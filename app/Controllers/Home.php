<?php
namespace App\Controllers;
class Home extends BaseController
{
    protected $helpers = ['url'];
    public function index(): string { return view('pages/index'); }
    public function booking(): string { return view('pages/booking'); }
    public function login(): string { return view('pages/login'); }
    public function register(): string { return view('pages/register'); }
    public function member(): string { return view('pages/member'); }
    public function partners(): string { return view('pages/partners'); }
}
