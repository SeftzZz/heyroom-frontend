<?php
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$routes->get('/', 'Home::index');
$routes->get('index.html', 'LegacyUrls::home');
foreach (['booking', 'login', 'register', 'member', 'partners'] as $page) {
    $routes->get($page, 'Home::' . $page);
    $routes->get($page . '.html', 'LegacyUrls::page/' . $page);
}
$routes->get('data/([a-z-]+)\.json', 'DemoData::show/$1');
