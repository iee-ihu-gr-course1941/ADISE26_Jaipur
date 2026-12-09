<?php

declare(strict_types=1);

namespace Jaipur\Controllers;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\TokenType;
use Jaipur\Core\Gameplay\Game;
use Jaipur\Core\Gameplay\PlayerId;
use Jaipur\Core\Gameplay\Round;
use Jaipur\Core\Gameplay\RoundActionReturn;
use Jaipur\Database\GameDao;
use mysqli;
use mysqli_sql_exception;
use TypeError;
use ValueError;
use function Jaipur\Database\connect;

// Handle the logic of game HTTP requests
final readonly class GameController {
    private mysqli $db;
    private GameDao $dao;

    public function __construct() {
        $this->db = connect();
        $this->dao = new GameDao($this->db);
    }


    // Hide the round state data that the given player isn't allowed to view
    public function sanitize(array $roundState, int $playerId): array {
        $bonusTokenValues = [TokenType::Bonus3->value, TokenType::Bonus4->value, TokenType::Bonus5->value];
        $opponentPlayerId = PlayerId::from($playerId)->opponent()->value;

        $roundState['deckSize'] = count($roundState['deck']);
        unset($roundState['deck']);

        foreach ($bonusTokenValues as $bonusTokenValue) {
            $roundState['bank'][$bonusTokenValue] = count($roundState['bank'][$bonusTokenValue]);
        }

        $roundState['playerAreas'][$opponentPlayerId]['handSize'] = count($roundState['playerAreas'][$opponentPlayerId]['hand']);
        unset($roundState['playerAreas'][$opponentPlayerId]['hand']);

        $roundState['playerAreas'][$opponentPlayerId]['herdNonZero'] = $roundState['playerAreas'][$opponentPlayerId]['herd'] > 0;
        unset($roundState['playerAreas'][$opponentPlayerId]['herd']);

        $roundState['playerAreas'][$opponentPlayerId]['tokens'] = array_map(
            fn(array $token) => in_array($token['type'], $bonusTokenValues, true) ? ['type' => $token['type'], 'value' => null] : $token,
            $roundState['playerAreas'][$opponentPlayerId]['tokens']
        );

        return $roundState;
    }


    public function create(array $inputData, int $playerId): void {
        try {
            $game = new Game($inputData['player_1_name'], $inputData['player_2_name'], $inputData['config']);
            $game->startRound(); // Doesn't check for null because a user should always be able to start a new game
            $state = $game->export();
            $id = $this->dao->insert($state);
        }

        catch (TypeError | ValueError) {
            http_response_code(400);
            return;
        }

        catch (mysqli_sql_exception) {
            http_response_code(422);
            return;
        }

        $state['round_state'] = $this->sanitize($state['round_state'], $playerId);

        http_response_code(201);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['id' => $id, 'state' => $state]);
    }


    public function get(int $id, int $playerId): void {
        $fetchedData = $this->dao->read($id, false);

        if ($fetchedData === null) {
            http_response_code(404);
            return;
        }

        if ($fetchedData['round_state'] !== null) {
            $fetchedData['round_state'] = $this->sanitize($fetchedData['round_state'], $playerId);
        }

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['data' => $fetchedData]);
    }


    // Both take() and sell() are executed here
    private function executeRoundAction(int $id, int $playerId, array $cardIds, callable $action): void {
        $authenticatedPlayerId = PlayerId::tryFrom($playerId);
        if ($authenticatedPlayerId === null) {
            http_response_code(400);
            return;
        }

        try {
            $cards = array_map(Card::from(...), $cardIds);
        }

        catch (TypeError | ValueError) {
            http_response_code(400);
            return;
        }

        // This entire block is passed to GameDao::runInTransaction() and it's executed there as a transaction. The row
        // selected by GameDao::read() is locked until this transaction ends
        $state = $this->dao->runInTransaction(function () use ($id, $authenticatedPlayerId, $cards, $action): ?array {
            $fetchedData = $this->dao->read($id, true);
            if ($fetchedData === null) {
                http_response_code(404);
                return null;
            }

            $game = new Game($fetchedData['player_1_name'], $fetchedData['player_2_name'], $fetchedData['config']);
            $game->load($fetchedData);

            if ($game->activeRound === null) {
                http_response_code(409);
                return null;
            }

            $roundActionReturn = $action($game->activeRound, $cards, $authenticatedPlayerId);

            if ($roundActionReturn === RoundActionReturn::TurnViolation) {
                http_response_code(403);
                return null;
            }

            if ($roundActionReturn !== RoundActionReturn::Success && $roundActionReturn !== RoundActionReturn::SuccessRoundOver) {
                http_response_code(422);
                return null;
            }

            if ($roundActionReturn === RoundActionReturn::SuccessRoundOver) {
                $game->endRound();
            }

            $state = $game->export();
            $updateData = [
                'player_1_seals' => $state['player_1_seals'], 'player_2_seals' => $state['player_2_seals'], 'round_starting_player_id' => $state['round_starting_player_id'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($updateData, $id);
            return $state;
        });

        if ($state === null) {
            return;
        }

        if ($state['round_state'] !== null) {
            $state['round_state'] = $this->sanitize($state['round_state'], $playerId);
        }

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['data' => $state]);
    }

    public function take(int $id, int $playerId, array $targetCardIndices, array $exchangeCardIds): void {
        if (array_any($targetCardIndices, fn($targetCardIndex) => !is_int($targetCardIndex))) {
            http_response_code(400);
            return;
        }

        $this->executeRoundAction(
            $id,
            $playerId,
            $exchangeCardIds,
            fn(Round $activeRound, array $exchangeCards, PlayerId $authenticatedPlayerId): RoundActionReturn => $activeRound->executeTakeAction($targetCardIndices, $exchangeCards, $authenticatedPlayerId)
        );
    }

    public function sell(int $id, int $playerId, array $saleCardIds): void {
        $this->executeRoundAction(
            $id,
            $playerId,
            $saleCardIds,
            fn($activeRound, array $saleCards, PlayerId $authenticatedPlayerId): RoundActionReturn => $activeRound->executeSellAction($saleCards, $authenticatedPlayerId)
        );
    }
}
