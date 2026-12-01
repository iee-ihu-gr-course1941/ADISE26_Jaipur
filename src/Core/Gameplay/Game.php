<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Config\Config;

// The class represents a full Jaipur game
class Game {
    public private(set) Player $player1;
    public private(set) Player $player2;
    public private(set) ?Round $activeRound = null;
    private PlayerId $nextRoundStartingPlayerId = PlayerId::Player1;

    public function __construct(private readonly Config $config) {
        $this->player1 = new Player("Player 1", PlayerId::Player1, 0);
        $this->player2 = new Player("Player 2", PlayerId::Player2, 0);
    }


    public function status(): GameStatus {
        $winsRequired = $this->config->bestOf->winsRequired();

        if ($this->player1->seals === $winsRequired) {
            return GameStatus::Player1Win;
        }

        if ($this->player2->seals === $winsRequired) {
            return GameStatus::Player2Win;
        }

        return GameStatus::InProgress;
    }


    public function startRound(): ?Round {
        // Cannot start a round after the game has ended or if there is another active round
        if ($this->status() !== GameStatus::InProgress || $this->activeRound !== null) {
            return null;
        }

        $this->activeRound = new Round($this->config->wildDeck, $this->config->gameScale, $this->config->tokenPricing, $this->config->marketSize, $this->config->handLimit, $this->nextRoundStartingPlayerId);
        return $this->activeRound;
    }


    public function endRound(): ?GameStatus {
        // Cannot end a non-existent or in progress round
        if ($this->activeRound === null || $this->activeRound->status === RoundStatus::InProgress) {
            return null;
        }

        // The loser of the round is the one who will play first in the next one. If the round was a draw, the other player
        // will start first now
        switch ($this->activeRound->status) {
            case RoundStatus::Player1Win:
                $this->player1->addSeal();
                $this->nextRoundStartingPlayerId = PlayerId::Player2;
                break;

            case RoundStatus::Player2Win:
                $this->player2->addSeal();
                $this->nextRoundStartingPlayerId = PlayerId::Player1;
                break;

            case RoundStatus::Draw:
                $this->nextRoundStartingPlayerId = $this->nextRoundStartingPlayerId->opponent();
                break;

            case RoundStatus::InProgress:
                break;
        }

        $this->activeRound = null;

        return $this->status();
    }
}
