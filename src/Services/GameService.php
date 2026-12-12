<?php

declare(strict_types=1);

namespace Jaipur\Services;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\TokenType;
use Jaipur\Core\Config\BestOf;
use Jaipur\Core\Gameplay\Game;
use Jaipur\Core\Gameplay\GameStatus;
use Jaipur\Core\Gameplay\PlayerId;
use Jaipur\Core\Gameplay\Round;
use Jaipur\Core\Gameplay\RoundActionReturn;
use Jaipur\Database\GameDao;
use mysqli_sql_exception;
use TypeError;
use ValueError;
use function lib\generateRandomCode;

// Handle the logic of game mechanics
final readonly class GameService {
    public function __construct(private GameDao $dao) {}


    // Hide the round state data that the given player isn't allowed to view
    private function sanitize(array $roundState, int $playerId): array {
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


    // Find the player id from the given session id
    private function resolvePlayerId(array $fetchedState, string $sid): ?int {
        if (hash_equals($fetchedState['player_1_sid'], $sid)) {
            return 1;
        }

        if ($fetchedState['player_2_sid'] !== null && hash_equals($fetchedState['player_2_sid'], $sid)) {
            return 2;
        }

        return null;
    }


    // Player 1 creates the lobby. A transaction is not needed because only a single INSERT is executed
    public function create(string $sid, string $player1Name, array $config): array|GameError {
        try {
            $game = Game::create($player1Name, $config);
        }

        catch (TypeError | ValueError) {
            return GameError::InvalidInput;
        }

        $state = $game->export();

        // Generate a random 4 character code. If it's not unique (MySQL exception code 1062), regenerate it
        while (true) {
            $code = generateRandomCode();
            try {
                $this->dao->insert(['code' => $code, 'player_1_sid' => $sid, ...$state]);
                break;
            }

            catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
            }
        }

        return ['code' => $code, 'state' => $state];
    }


    // Player 2 joins the lobby
    public function join(string $code, string $sid, string $player2Name): array|GameError {
        // This entire block is passed to GameDao::runInTransaction() and it's executed there as a transaction. The
        // row selected by GameDao::read() is locked until this transaction ends
        $state = $this->dao->runInTransaction(function () use ($code, $sid, $player2Name): array|GameError {
            $fetchedState = $this->dao->read($code, true);

            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            // The host cannot join their own lobby and a full lobby cannot be joined
            if (hash_equals($fetchedState['player_1_sid'], $sid) || $fetchedState['player_2_sid'] !== null) {
                return GameError::InvalidState;
            }

            $game = Game::load($fetchedState);
            $game->addPlayer2($player2Name);
            $game->startRound();

            $state = $game->export();
            $updateData = [
                'player_2_sid' => $sid,
                'player_2_name' => $state['player_2_name'],
                'player_2_seals' => $state['player_2_seals'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($code, $updateData);
            return $state;
        });

        if ($state instanceof GameError) {
            return $state;
        }

        if ($state['round_state'] !== null) {
            $state['round_state'] = $this->sanitize($state['round_state'], 2);
        }

        return $state;
    }


    public function get(string $code, string $sid): array|GameError {
        $fetchedState = $this->dao->read($code, false);

        if ($fetchedState === null) {
            return GameError::DoesNotExist;
        }

        $playerId = $this->resolvePlayerId($fetchedState, $sid);
        if ($playerId === null) {
            return GameError::NotAllowed;
        }

        $game = Game::load($fetchedState);
        $state = $game->export();

        if ($state['round_state'] !== null) {
            $state['round_state'] = $this->sanitize($state['round_state'], $playerId);
        }

        return $state;
    }


    // Both take() and sell() are executed here
    private function executeRoundAction(string $code, string $sid, array $cardIds, callable $action): array|GameError {
        try {
            $cards = array_map(Card::from(...), $cardIds);
        }

        catch (TypeError | ValueError) {
            return GameError::InvalidInput;
        }

        $result = $this->dao->runInTransaction(function () use ($code, $sid, $cards, $action): array|GameError {
            $fetchedState = $this->dao->read($code, true);
            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId === null) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->status() !== GameStatus::InProgress || $game->round === null) {
                return GameError::InvalidState;
            }

            $roundActionReturn = $action($game->round, $cards, PlayerId::from($playerId));

            if ($roundActionReturn === RoundActionReturn::TurnViolation) {
                return GameError::NotAllowed;
            }

            if ($roundActionReturn !== RoundActionReturn::Success && $roundActionReturn !== RoundActionReturn::SuccessRoundOver) {
                return GameError::IllegalMove;
            }

            if ($roundActionReturn === RoundActionReturn::SuccessRoundOver) {
                $game->endRound();
            }

            $state = $game->export();
            $updateData = [
                'player_1_seals' => $state['player_1_seals'],
                'player_2_seals' => $state['player_2_seals'],
                'round_starting_player_id' => $state['round_starting_player_id'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($code, $updateData);
            return [$state, $playerId];
        });

        if ($result instanceof GameError) {
            return $result;
        }

        [$state, $playerId] = $result;

        if ($state['round_state'] !== null) {
            $state['round_state'] = $this->sanitize($state['round_state'], $playerId);
        }

        return $state;
    }

    public function take(string $code, string $sid, array $targetCardIndices, array $exchangeCardIds): array|GameError {
        return $this->executeRoundAction(
            $code,
            $sid,
            $exchangeCardIds,
            fn(Round $round, array $exchangeCards, PlayerId $authenticatedPlayerId): RoundActionReturn => $round->executeTakeAction($targetCardIndices, $exchangeCards, $authenticatedPlayerId)
        );
    }

    public function sell(string $code, string $sid, array $saleCardIds): array|GameError {
        return $this->executeRoundAction(
            $code,
            $sid,
            $saleCardIds,
            fn($round, array $saleCards, PlayerId $authenticatedPlayerId): RoundActionReturn => $round->executeSellAction($saleCards, $authenticatedPlayerId)
        );
    }


    public function newRound(string $code, string $sid): array|GameError {
        $result = $this->dao->runInTransaction(function () use ($code, $sid): array|GameError {
            $fetchedState = $this->dao->read($code, true);

            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            // Only the host can start a new round
            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId !== 1) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->player2 === null || $game->status() !== GameStatus::InProgress || $game->round !== null) {
                return GameError::InvalidState;
            }

            $game->startRound();
            $state = $game->export();

            $updateData = [
                'player_1_seals' => $state['player_1_seals'],
                'player_2_seals' => $state['player_2_seals'],
                'round_starting_player_id' => $state['round_starting_player_id'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($code, $updateData);
            return [$state, $playerId];
        });

        if ($result instanceof GameError) {
            return $result;
        }

        [$state, $playerId] = $result;
        $state['round_state'] = $this->sanitize($state['round_state'], $playerId);

        return $state;
    }


    public function forfeit(string $code, string $sid): array|GameError {
        return $this->dao->runInTransaction(function () use ($code, $sid): array|GameError {
            $fetchedState = $this->dao->read($code, true);

            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId === null) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->player2 === null || $game->status() !== GameStatus::InProgress) {
                return GameError::InvalidState;
            }

            $game->forfeit(PlayerId::from($playerId));
            $state = $game->export();

            $this->dao->update($code, [
                'forfeit_player_id' => $state['forfeit_player_id'],
                'round_starting_player_id' => $state['round_starting_player_id'],
                'round_state' => $state['round_state']
            ]);

            return $state;
        });
    }


    public function score(string $sid1, string $sid2): array {
        $games = $this->dao->findGames($sid1, $sid2);
        $score1 = 0;
        $score2 = 0;
        foreach ($games as $game) {
            if ($game['forfeit_player_id'] === 2) {
                $score1 += 1;
                continue;
            }

            else if ($game['forfeit_player_id'] === 1) {
                $score2 += 1;
                continue;
            }

            $game['config'] = json_decode($game['config'], true);
            $winsRequired = BestOf::from($game['config']['bestOf'])->winsRequired();

            if ($game['player_1_seals'] === $winsRequired) {
                $score1 += 1;
            }

            else if ($game['player_2_seals'] === $winsRequired) {
                $score2 += 1;
            }
        }

        return [$sid1 => $score1, $sid2 => $score2];
    }
}
