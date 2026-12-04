<?php

declare(strict_types=1);

namespace Jaipur;

use Jaipur\Controllers\GameController;

require __DIR__ . '/vendor/autoload.php';

$gameController = new GameController(2);
