<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Config\Config;

class Game {
    public private(set) Player $player1;
    public private(set) Player $player2;
    public private(set) ?Round $activeRound = null;

    public function __construct(private readonly Config $config) {
        $this->player1 = new Player("Player 1", PlayerId::Player1, 0);
        $this->player2 = new Player("Player 2", PlayerId::Player2, 0);
    }


    public function status(): GameStatus {
        if ($this->player1->seals === $this->config->bestOf->winsRequired()) {
            return GameStatus::Player1Win;
        }

        if ($this->player2->seals === $this->config->bestOf->winsRequired()) {
            return GameStatus::Player2Win;
        }

        return GameStatus::InProgress;
    }


    public function startRound(): Round {
        $this->activeRound = new Round($this->config->wildDeck, $this->config->gameScale, $this->config->tokenPricing, $this->config->marketSize, $this->config->handLimit);
        return $this->activeRound;
    }


    public function endRound(RoundResult $roundResult): GameStatus {
        $this->activeRound = null;

        match ($roundResult) {
            RoundResult::Player1Win => $this->player1->addSeal(),
            RoundResult::Player2Win => $this->player2->addSeal(),
            RoundResult::Draw => null
        };

        return $this->status();
    }
}
