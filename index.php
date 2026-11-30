<?php

declare(strict_types=1);

use Jaipur\Core\Config\Config;
use Jaipur\Core\Gameplay\Game;

require __DIR__ . '/vendor/autoload.php';

$config = new Config();
$game = new Game($config);
