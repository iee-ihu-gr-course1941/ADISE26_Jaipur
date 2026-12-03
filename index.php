<?php

declare(strict_types=1);

namespace Jaipur;

use Jaipur\Core\Config\Config;
use Jaipur\Core\Gameplay\Game;
use Jaipur\Database\GameDao;

require __DIR__ . '/vendor/autoload.php';

$config = new Config();
$game = new Game("Player 1", "Player 2", $config);
$game->startRound();
$db = Database\connect();
$gameDao = new GameDao($db);
$gameDao->update('round_state', $game->export()['round_state'], 2);
$db->close();
