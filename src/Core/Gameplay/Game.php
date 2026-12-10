<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Config\BestOf;
use Jaipur\Core\Config\Config;
use Jaipur\Core\Config\GameScale;
use Jaipur\Core\Config\HandLimit;
use Jaipur\Core\Config\MarketSize;
use Jaipur\Core\Config\TokenPricing;
use LogicException;

// The class represents a full Jaipur game
final class Game {
    public private(set) Player $player1;
    public private(set) ?Player $player2 = null;
    public private(set) Config $config;
    public private(set) PlayerId $roundStartingPlayerId = PlayerId::Player1;
    public private(set) ?Round $activeRound = null;

    public function __construct(string $player1Name, array $configData) {
        $this->player1 = new Player($player1Name, PlayerId::Player1, 0);
        $this->config = Config::fromArray($configData);
    }


    public function addPlayer2(string $player2Name): void {
        if ($this->player2 !== null) {
            throw new LogicException('The player 2 slot is already taken.');
        }

        $this->player2 = new Player($player2Name, PlayerId::Player2, 0);
    }


    public function status(): GameStatus {
        $winsRequired = $this->config->bestOf->winsRequired();

        if ($this->player1->seals === $winsRequired) {
            return GameStatus::Player1Win;
        }

        if ($this->player2?->seals === $winsRequired) {
            return GameStatus::Player2Win;
        }

        return GameStatus::InProgress;
    }


    public function load(array $data): void {
        $this->player1 = new Player($data['player_1_name'], PlayerId::Player1, $data['player_1_seals']);
        $this->config = Config::fromArray($data['config']);
        $this->player2 = ($data['player_2_name'] !== null) ? new Player($data['player_2_name'], PlayerId::Player2, $data['player_2_seals']) : null;

        $this->roundStartingPlayerId = PlayerId::from($data['round_starting_player_id']);

        if ($data['round_state']) { // data['round_state'] is null before the start and at the end of rounds
            $this->activeRound = new Round($this->config->wildDeck, $this->config->gameScale, $this->config->tokenPricing, $this->config->marketSize, $this->config->handLimit);
            $this->activeRound->load($data['round_state']);
        }
    }


    public function export(): array {
        $exportedConfig = [
            'wildDeck' => $this->config->wildDeck,
            'gameScale' => $this->config->gameScale->value,
            'tokenPricing' => $this->config->tokenPricing->value,
            'marketSize' => $this->config->marketSize->value,
            'handLimit' => $this->config->handLimit->value,
            'bestOf' => $this->config->bestOf->value
        ];

        return [
            'player_1_name' => $this->player1->name,
            'player_1_seals' => $this->player1->seals,
            'player_2_name' => $this->player2?->name,
            'player_2_seals' => $this->player2?->seals ?? 0,
            'config' => $exportedConfig,
            'round_starting_player_id' => $this->roundStartingPlayerId->value,
            'round_state' => $this->activeRound?->export()
        ];
    }


    public function startRound(): void {
        if ($this->player2 === null || $this->status() !== GameStatus::InProgress || $this->activeRound !== null) {
            throw new LogicException('Cannot start a round before player 2 joins, after the game has ended or if there is another active round.');
        }

        $this->activeRound = new Round($this->config->wildDeck, $this->config->gameScale, $this->config->tokenPricing, $this->config->marketSize, $this->config->handLimit);
        $this->activeRound->setup($this->roundStartingPlayerId);
    }


    public function endRound(): void {
        if ($this->activeRound === null || $this->activeRound->status === RoundStatus::InProgress) {
            throw new LogicException('Cannot end a non-existent or in-progress round.');
        }

        // The loser of the round is the one who will play first in the next one. If the round was a draw, the other player
        // will start first now
        switch ($this->activeRound->status) {
            case RoundStatus::Player1Win:
                $this->player1->addSeal();
                $this->roundStartingPlayerId = PlayerId::Player2;
                break;

            case RoundStatus::Player2Win:
                $this->player2->addSeal();
                $this->roundStartingPlayerId = PlayerId::Player1;
                break;

            case RoundStatus::Draw:
                $this->roundStartingPlayerId = $this->roundStartingPlayerId->opponent();
                break;

            case RoundStatus::InProgress:
                break;
        }

        $this->activeRound = null;
    }
}
