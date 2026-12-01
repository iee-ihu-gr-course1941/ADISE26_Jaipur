<?php

declare(strict_types=1);

use Jaipur\Database\GameRepository;

require __DIR__ . '/vendor/autoload.php';

$gameRepository = new GameRepository();
$gameRepository->createTable();
