<?php
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$routes->match(['get', 'head'], '/', 'Home::index');
$routes->match(['get', 'head'], 'index.html', 'LegacyUrls::home');
foreach (['booking', 'login', 'register', 'member', 'partners'] as $page) {
    $routes->match(['get', 'head'], $page, 'Home::' . $page);
    $routes->match(['get', 'head'], $page . '.html', 'LegacyUrls::page/' . $page);
}
$routes->match(['get', 'head'], 'data/([a-z-]+)\.json', 'DemoData::show/$1');

foreach (['privacy','cancellation'] as $legal) { $routes->match(['get','head'], $legal, 'Home::legal/'.$legal); }

$routes->get('member-api/snapshot', 'MemberGateway::handle/snapshot');
$routes->post('member-api/(:segment)', 'MemberGateway::handle/$1');


$routes->match(['get','head'], 'terms', 'Home::information/terms-content');
$routes->match(['get','head'], 'contact', 'Home::information/contact-content');
$routes->match(['get','head'], 'terms-and-conditions', 'Home::informationAlias/terms');
$routes->match(['get','head'], 'contact-us', 'Home::informationAlias/contact');


$routes->match(['get','head'], 'faq', 'Home::information/faq-content');
$routes->match(['get','head'], 'refund-policy', 'Home::information/refund-content');
$routes->match(['get','head'], 'refund', 'Home::informationAlias/refund');
$routes->match(['get','head'], 'payment/(:segment)', 'Payments::show/$1');
$routes->post('payment/(:segment)/start', 'Payments::start/$1');
$routes->post('payment/(:segment)/refresh', 'Payments::refresh/$1');
$routes->post('ipaymu/notify/(:segment)/(:segment)', 'Payments::notify/$1/$2');


$routes->post('payment/(:segment)/check-auth', 'Payments::checkAuth/$1');


$routes->post('doku/notify', 'Payments::dokuNotify');
