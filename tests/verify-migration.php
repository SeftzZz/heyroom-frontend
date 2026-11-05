<?php
require __DIR__ . '/../vendor/autoload.php';
foreach (glob(__DIR__ . '/../app/Data/*.json') as $file) {
    json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
}
foreach (['index', 'booking', 'login', 'register', 'member', 'partners'] as $page) {
    $path = __DIR__ . '/../app/Views/pages/' . $page . '.php';
    if (!is_file($path) || !str_contains(file_get_contents($path), 'layouts/main')) {
        throw new RuntimeException('Missing CI view: ' . $page);
    }
}
foreach (['booking.js', 'member-store.js', 'search-controls.js'] as $asset) {
    if (!is_file(__DIR__ . '/../public/' . $asset)) {
        throw new RuntimeException('Missing asset: ' . $asset);
    }
}
echo "Migration structure and JSON checks passed.\n";
