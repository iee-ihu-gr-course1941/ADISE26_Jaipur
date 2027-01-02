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
use Jaipur\Core\Gameplay\RoundStatus;
use Jaipur\Database\GameDao;
use mysqli_sql_exception;
use TypeError;
use ValueError;

// Handle the logic of game mechanics
final readonly class GameService {
    public function __construct(private GameDao $dao) {}


    private function generateRandomCode(): string {
        // O and 0 removed
        $candidateChars = [
            'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X',
            'Y', 'Z', '1', '2', '3', '4', '5', '6', '7', '8', '9'
        ];

        $code = '';
        for ($i = 0; $i < 4; $i += 1) {
            $code .= $candidateChars[random_int(0, count($candidateChars) - 1)];
        }

        return $code;
    }


    // Find the player id from the given session id
    private function resolvePlayerId(array $state, string $sid): PlayerId {
        if (hash_equals($state['player_1_sid'], $sid)) {
            return PlayerId::Player1;
        }

        if ($state['player_2_sid'] !== null && hash_equals($state['player_2_sid'], $sid)) {
            return PlayerId::Player2;
        }

        return PlayerId::Spectator;
    }


    private function sanitize(array $roundState, PlayerId $playerId): array {
        $illegalToView = ($playerId === PlayerId::Spectator) ? [PlayerId::Player1->value, PlayerId::Player2->value] : [$playerId->opponent()->value];
        $bonusTokenTypes = [TokenType::Bonus3->value, TokenType::Bonus4->value, TokenType::Bonus5->value];

        $roundState['deckSize'] = count($roundState['deck']);
        unset($roundState['deck']);

        foreach ($bonusTokenTypes as $bonusTokenType) {
            $roundState['bank'][$bonusTokenType] = count($roundState['bank'][$bonusTokenType]);
        }

        foreach ($illegalToView as $currentPlayerId) {
            $roundState['playerAreas'][$currentPlayerId]['handSize'] = count($roundState['playerAreas'][$currentPlayerId]['hand']);
            unset($roundState['playerAreas'][$currentPlayerId]['hand']);

            $roundState['playerAreas'][$currentPlayerId]['herdNonZero'] = $roundState['playerAreas'][$currentPlayerId]['herd'] > 0;
            unset($roundState['playerAreas'][$currentPlayerId]['herd']);

            $roundState['playerAreas'][$currentPlayerId]['tokens'] = array_map(
                fn(array $token) => in_array($token['type'], $bonusTokenTypes, true) ? ['type' => $token['type'], 'value' => null] : $token,
                $roundState['playerAreas'][$currentPlayerId]['tokens']
            );
        }

        return $roundState;
    }


    // Attach the current user player id and hide the round state data that they aren't allowed to view. Sanitization is
    // skipped if the round/game is over
    private function present(array $state, PlayerId $currentUserPlayerId): array {
        $state['currentUserPlayerId'] = $currentUserPlayerId->value;

        if ($state['round_state'] !== null && $state['round_state']['status'] === RoundStatus::InProgress->value && $state['forfeit_player_id'] === null) {
            $state['round_state'] = $this->sanitize($state['round_state'], $currentUserPlayerId);
        }

        return $state;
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
            $code = $this->generateRandomCode();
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

        return ['code' => $code, 'state' => $this->present($state, PlayerId::Player1)];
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

            // The host cannot join their own lobby
            if (hash_equals($fetchedState['player_1_sid'], $sid)) {
                return GameError::NotAllowed;
            }

            // A full lobby cannot be joined
            if ($fetchedState['player_2_sid'] !== null) {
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
                'round_number' => $state['round_number'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($code, $updateData);
            return $state;
        });

        if ($state instanceof GameError) {
            return $state;
        }

        return ['state' => $this->present($state, PlayerId::Player2)];
    }


    public function get(string $code, string $sid): array|GameError {
        $fetchedState = $this->dao->read($code, false);

        if ($fetchedState === null) {
            return GameError::DoesNotExist;
        }

        $game = Game::load($fetchedState);
        $state = $game->export();

        return ['state' => $this->present($state, $this->resolvePlayerId($fetchedState, $sid))];
    }


    // Both take() and sell() are executed here
    private function executeRoundAction(string $code, string $sid, array $cardIds, callable $action): array|GameError|RoundActionReturn {
        try {
            $cards = array_map(Card::from(...), $cardIds);
        }

        catch (TypeError | ValueError) {
            return GameError::InvalidInput;
        }

        $result = $this->dao->runInTransaction(function () use ($code, $sid, $cards, $action): array|GameError|RoundActionReturn {
            $fetchedState = $this->dao->read($code, true);
            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId === PlayerId::Spectator) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->status() !== GameStatus::InProgress || $game->round?->status !== RoundStatus::InProgress) {
                return GameError::InvalidState;
            }

            $roundActionReturn = $action($game->round, $cards, $playerId);

            if ($roundActionReturn === RoundActionReturn::InvalidInput) {
                return GameError::InvalidInput;
            }

            if ($roundActionReturn === RoundActionReturn::TurnViolation) {
                return GameError::NotAllowed;
            }

            if ($roundActionReturn !== RoundActionReturn::Success && $roundActionReturn !== RoundActionReturn::SuccessRoundOver) {
                return $roundActionReturn;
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

        if (!is_array($result)) {
            return $result;
        }

        [$state, $playerId] = $result;
        return ['state' => $this->present($state, $playerId)];
    }

    public function take(string $code, string $sid, array $targetCardIndices, array $exchangeCardIds): array|GameError|RoundActionReturn {
        return $this->executeRoundAction(
            $code,
            $sid,
            $exchangeCardIds,
            fn(Round $round, array $exchangeCards, PlayerId $authenticatedPlayerId): RoundActionReturn => $round->executeTakeAction($targetCardIndices, $exchangeCards, $authenticatedPlayerId)
        );
    }

    public function sell(string $code, string $sid, array $saleCardIds): array|GameError|RoundActionReturn {
        $earnedBonusTokenValue = null;

        $state = $this->executeRoundAction(
            $code,
            $sid,
            $saleCardIds,
            function (Round $round, array $saleCards, PlayerId $authenticatedPlayerId) use (&$earnedBonusTokenValue): RoundActionReturn {
                $result = $round->executeSellAction($saleCards, $authenticatedPlayerId);
                $earnedBonusTokenValue = $round->lastEarnedBonusTokenValue;
                return $result;
            }
        );

        if (!is_array($state)) {
            return $state;
        }

        return [...$state, 'earned_bonus_token_value' => $earnedBonusTokenValue];
    }


    public function newRound(string $code, string $sid): array|GameError {
        $result = $this->dao->runInTransaction(function () use ($code, $sid): array|GameError {
            $fetchedState = $this->dao->read($code, true);

            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId === PlayerId::Spectator) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->player2 === null || $game->status() !== GameStatus::InProgress || $game->round?->status === RoundStatus::InProgress) {
                return GameError::InvalidState;
            }

            $game->startRound();
            $state = $game->export();

            $updateData = [
                'player_1_seals' => $state['player_1_seals'],
                'player_2_seals' => $state['player_2_seals'],
                'round_starting_player_id' => $state['round_starting_player_id'],
                'round_number' => $state['round_number'],
                'round_state' => $state['round_state']
            ];

            $this->dao->update($code, $updateData);
            return [$state, $playerId];
        });

        if ($result instanceof GameError) {
            return $result;
        }

        [$state, $playerId] = $result;
        return ['state' => $this->present($state, $playerId)];
    }


    public function forfeit(string $code, string $sid): array|GameError {
        $result = $this->dao->runInTransaction(function () use ($code, $sid): array|GameError {
            $fetchedState = $this->dao->read($code, true);

            if ($fetchedState === null) {
                return GameError::DoesNotExist;
            }

            $playerId = $this->resolvePlayerId($fetchedState, $sid);
            if ($playerId === PlayerId::Spectator) {
                return GameError::NotAllowed;
            }

            $game = Game::load($fetchedState);

            if ($game->player2 === null || $game->status() !== GameStatus::InProgress) {
                return GameError::InvalidState;
            }

            $game->forfeit($playerId);
            $state = $game->export();

            $this->dao->update($code, [
                'forfeit_player_id' => $state['forfeit_player_id'],
                'round_starting_player_id' => $state['round_starting_player_id'],
                'round_state' => $state['round_state']
            ]);

            return [$state, $playerId];
        });

        if ($result instanceof GameError) {
            return $result;
        }

        [$state, $playerId] = $result;
        return ['state' => $this->present($state, $playerId)];
    }


    public function scores(string $code): array|GameError {
        $fetchedState = $this->dao->read($code, false);

        if ($fetchedState === null) {
            return GameError::DoesNotExist;
        }

        if ($fetchedState['player_2_sid'] === null) {
            return GameError::InvalidState;
        }

        $games = $this->dao->findGames($fetchedState['player_1_sid'], $fetchedState['player_2_sid']);
        $score1 = 0;
        $score2 = 0;
        foreach ($games as $game) {
            $winnerSid = null;

            if ($game['forfeit_player_id'] === 2) {
                $winnerSid = $game['player_1_sid'];
            }

            elseif ($game['forfeit_player_id'] === 1) {
                $winnerSid = $game['player_2_sid'];
            }

            else {
                $config = json_decode($game['config'], true);
                $winsRequired = BestOf::from($config['bestOf'])->winsRequired();

                if ($game['player_1_seals'] === $winsRequired) {
                    $winnerSid = $game['player_1_sid'];
                }

                else if ($game['player_2_seals'] === $winsRequired) {
                    $winnerSid = $game['player_2_sid'];
                }
            }

            if ($winnerSid === null) {
                continue;
            }

            if (hash_equals($fetchedState['player_1_sid'], $winnerSid)) {
                $score1 += 1;
            }

            elseif (hash_equals($fetchedState['player_2_sid'], $winnerSid)) {
                $score2 += 1;
            }
        }

        return ['score' => [1 => $score1, 2 => $score2]];
    }
}
