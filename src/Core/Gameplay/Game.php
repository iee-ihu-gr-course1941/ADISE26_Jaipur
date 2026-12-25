<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Config\Config;
use LogicException;

// The class represents a full Jaipur game
final class Game {
    private function __construct(
        public private(set) readonly Player $player1,
        public private(set) ?Player $player2,
        public private(set) ?PlayerId $forfeitPlayerId,
        public private(set) readonly Config $config,
        public private(set) ?PlayerId $roundStartingPlayerId,
        public private(set) int $roundNumber,
        public private(set) ?Round $round
    ) {}


    public static function create(string $player1Name, array $configData): self {
        return new self(
            new Player($player1Name, PlayerId::Player1, 0),
            null,
            null,
            Config::fromArray($configData),
            PlayerId::Player1,
            0,
            null
        );
    }


    public static function load(array $state): self {
        $config = Config::fromArray($state['config']);

        $round = null;
        if ($state['round_state']) { // state['round_state'] is null before the start and at the end of rounds
            $round = new Round($config->wildDeck, $config->gameScale, $config->tokenPricing, $config->marketSize, $config->handLimit);
            $round->load($state['round_state']);
        }

        return new self(
            new Player($state['player_1_name'], PlayerId::Player1, $state['player_1_seals']),
            ($state['player_2_name'] !== null) ? new Player($state['player_2_name'], PlayerId::Player2, $state['player_2_seals']) : null,
            ($state['forfeit_player_id'] !== null) ? PlayerId::from($state['forfeit_player_id']) : null,
            $config,
            ($state['round_starting_player_id'] !== null) ? PlayerId::from($state['round_starting_player_id']) : null,
            $state['round_number'],
            $round
        );
    }


    public function addPlayer2(string $player2Name): void {
        if ($this->player2 !== null) {
            throw new LogicException('The player 2 slot is already taken.');
        }

        $this->player2 = new Player($player2Name, PlayerId::Player2, 0);
    }


    public function status(): GameStatus {
        $winsRequired = $this->config->bestOf->winsRequired();

        if ($this->forfeitPlayerId === PlayerId::Player2 || $this->player1->seals === $winsRequired) {
            return GameStatus::Player1Win;
        }

        if ($this->forfeitPlayerId === PlayerId::Player1 || $this->player2?->seals === $winsRequired) {
            return GameStatus::Player2Win;
        }

        return GameStatus::InProgress;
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
            'forfeit_player_id' => $this->forfeitPlayerId?->value,
            'config' => $exportedConfig,
            'round_starting_player_id' => $this->roundStartingPlayerId?->value,
            'round_number' => $this->roundNumber,
            'round_state' => $this->round?->export(),
            'status' => $this->status()->value,
            'max_player_area_cards' => $this->config->handLimit->value + $this->config->gameScale->nonRandomCardCopies()[Card::Camel->value]
        ];
    }


    public function forfeit(PlayerId $forfeitPlayerId): void {
        if ($this->player2 === null || $this->status() !== GameStatus::InProgress) {
            throw new LogicException('Invalid game forfeit conditions.');
        }

        $this->forfeitPlayerId = $forfeitPlayerId;
        $this->roundStartingPlayerId = null;
        $this->round = null;
    }


    public function startRound(): void {
        if ($this->player2 === null || $this->status() !== GameStatus::InProgress || $this->round?->status === RoundStatus::InProgress) {
            throw new LogicException('Invalid round start conditions.');
        }

        $this->round = new Round($this->config->wildDeck, $this->config->gameScale, $this->config->tokenPricing, $this->config->marketSize, $this->config->handLimit);
        $this->round->setup($this->roundStartingPlayerId);
        $this->roundNumber += 1;
    }


    public function endRound(): void {
        if ($this->player2 === null || $this->status() !== GameStatus::InProgress || $this->round?->status === RoundStatus::InProgress) {
            var_export($this->status());
            throw new LogicException('Invalid round end conditions.');
        }

        // The loser of the round is the one who will play first in the next one. If the round was a draw, the other player
        // will start first now
        switch ($this->round->status) {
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

        if ($this->status() !== GameStatus::InProgress) {
            $this->roundStartingPlayerId = null;
        }
    }
}
