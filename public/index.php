<?php

// Front controller, every unmatched HTTP request goes through this file (because of FallbackResource /jaipur/index.php
// in .htaccess) before being routed to the appropriate handler

declare(strict_types=1);

use Jaipur\Controllers\GameController;

require __DIR__ . '/../vendor/autoload.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$routes = [
    '/jaipur/' => ['GET'  => fn() => readfile(__DIR__ . "/../views/game.html")],
    '/jaipur/game/start' => ['POST' => fn() => new GameController(2)->start()]
];

$handlers = $routes[$path] ?? null;

if ($handlers === null) {
    http_response_code(404);
    exit;
}

if (!isset($handlers[$method])) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

$handlers[$method]();
