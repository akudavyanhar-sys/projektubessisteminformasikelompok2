<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$routes = [
    '/'            => '/public/login.php',
    '/login.php'   => '/public/login.php',
    '/logout.php'  => '/public/logout.php',
    '/pos.php'     => '/public/pos.php',
    '/menu.php'    => '/public/menu.php',
    '/struk.php'   => '/public/struk.php',
    '/laporan.php' => '/public/laporan.php',
];

if (isset($routes[$path])) {
    require __DIR__ . '/..' . $routes[$path];
} else {
    require __DIR__ . '/../public/login.php';
}
