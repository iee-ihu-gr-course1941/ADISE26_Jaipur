<?php

declare(strict_types=1);

use Jaipur\Core\Config\Config;
use Jaipur\Core\Gameplay\Game;
use Jaipur\Core\Gameplay\RoundResult;

require __DIR__ . '/vendor/autoload.php';

$config = new Config();
$game = new Game($config);

$gameStatus = $game->endRound(RoundResult::Player1Win);
var_dump($gameStatus);
echo "\n";

$gameStatus = $game->endRound(RoundResult::Player2Win);
var_dump($gameStatus);
echo "\n";

$gameStatus = $game->endRound(RoundResult::Player1Win);
var_dump($gameStatus);
echo "\n";
