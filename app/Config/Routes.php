<?php
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$routes->get('/', 'Home::index');
$routes->get('index.html', 'Home::index');
foreach (['booking', 'login', 'register', 'member', 'partners'] as $page) {
    $routes->get($page, 'Home::' . $page);
    // Retain old bookmarks, JS links, query strings and authentication return paths.
    $routes->get($page . '.html', 'Home::' . $page);
}
$routes->get('data/([a-z-]+)\.json', 'DemoData::show/$1');
