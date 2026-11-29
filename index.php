<?php

declare(strict_types=1);

use Jaipur\Game\Core\TokenType;
use Jaipur\Game\Round;
use Jaipur\Game\Config\Config;

require __DIR__ . '/vendor/autoload.php';

$config = new Config();
$board = new Round($config);

$board->player1->addToken($board->bank->takeToken(TokenType::Diamond));
$board->player1->addToken($board->bank->takeToken(TokenType::Bonus_4));
$board->player2->addToken($board->bank->takeToken(TokenType::Bonus_4));
$board->player2->addToken($board->bank->takeToken(TokenType::Cloth));
$board->player2->addToken($board->bank->takeToken(TokenType::Cloth));
$roundResult = $board->triggerRoundOverSequence();

var_export($roundResult);
echo "\n\n";
var_export($board->player1);
echo "\n\n";
var_export($board->player2);
