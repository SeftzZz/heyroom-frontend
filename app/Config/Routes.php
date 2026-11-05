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

foreach (['privacy','terms','cancellation'] as $legal) { $routes->match(['get','head'], $legal, 'Home::legal/'.$legal); }

$routes->get('member-api/snapshot', 'MemberGateway::handle/snapshot');
$routes->post('member-api/(:segment)', 'MemberGateway::handle/$1');
