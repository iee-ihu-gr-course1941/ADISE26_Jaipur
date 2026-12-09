<?php

// Front controller, every unmatched HTTP request goes through this file (because of FallbackResource /jaipur/index.php
// in .htaccess) before being routed to the appropriate handler

declare(strict_types=1);

use Jaipur\Controllers\GameController;

require __DIR__ . '/../vendor/autoload.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Protect against malformed URLs
if (!is_string($path)) {
    http_response_code(400);
    exit;
}

// routes = [path => [method => handler, method => handler, ...], ...]. All paths must use regex for compatibility, the
// path parts that will be utilized are in capturing groups. Array arguments are validated in the corresponding controller
$routes = [
    '#^/jaipur/\z#' => [
        'GET' => fn() => readfile(__DIR__ . '/../views/game.html')
    ],

    '#^/jaipur/games\z#' => [
        'POST' => fn() => new GameController()->create(
            [
                'player_1_name' => 'Kostas',
                'player_2_name' => 'Konstantinos',
                'config' => [
                    'wildDeck' => false,
                    'gameScale' => 0,
                    'tokenPricing' => 0,
                    'marketSize' => 5,
                    'handLimit' => 7,
                    'bestOf' => 3
                ]
            ],

            1
        )
    ],

    '#^/jaipur/games/([1-9]\d*)\z#' => [
        'GET' => fn(string $id) => new GameController()->get((int) $id, 2)
    ],

    '#^/jaipur/games/([1-9]\d*)/take\z#' => [
        'POST' => fn(string $id) => new GameController()->take((int) $id, 1, [0, 1, 2, 3], [])
    ],

    '#^/jaipur/games/([1-9]\d*)/sell\z#' => [
        'POST' => fn(string $id) => new GameController()->sell((int) $id, 2, [3, 3])
    ]
];

foreach ($routes as $pathPattern => $handlers) {
    if (preg_match($pathPattern, $path, $matches)) {
        if (!isset($handlers[$method])) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_keys($handlers)));
            exit;
        }

        // Execute the handler with 0 or more capturing groups passed as arguments
        $handlers[$method](...array_slice($matches, 1));
        exit;
    }
}

http_response_code(404);
