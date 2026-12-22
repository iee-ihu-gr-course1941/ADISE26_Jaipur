<?php

declare(strict_types=1);

namespace Jaipur\Controllers;

use Jaipur\Database\GameDao;
use Jaipur\Services\GameError;
use Jaipur\Services\GameService;
use function Jaipur\Database\connectToDatabase;

// Handle game HTTP requests. 401 errors are not thrown because with guest accounts every user is authenticated
final readonly class GameController {
    private GameService $service;

    public function __construct() {
        $this->service = new GameService(new GameDao(connectToDatabase()));
    }


    private function assignHttpStatusCode(GameError $error): void {
        http_response_code(match ($error) {
            GameError::InvalidInput => 400,
            GameError::NotAllowed => 403,
            GameError::DoesNotExist => 404,
            GameError::InvalidState => 409,
            GameError::IllegalMove => 422
        });
    }


    private function respond(array $payload, int $statusCode): void {
        $error = array_find($payload, fn(mixed $value) => $value instanceof GameError);

        if ($error instanceof GameError) {
            $this->assignHttpStatusCode($error);
            return;
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
    }


    // Player 1 creates the lobby. A transaction is not needed because only a single INSERT is executed
    public function create(string $sid, mixed $player1Name, mixed $config): void {
        if (!is_string($player1Name) || !is_array($config)) {
            http_response_code(400);
            return;
        }

        $state = $this->service->create($sid, $player1Name, $config);
        $this->respond(['state' => $state], 201);
    }


    // Player 2 joins the lobby
    public function join(string $code, string $sid, mixed $player2Name): void {
        if (!is_string($player2Name)) {
            http_response_code(400);
            return;
        }

        $state = $this->service->join($code, $sid, $player2Name);
        $this->respond(['state' => $state], 200);
    }


    public function get(string $code, string $sid): void {
        $state = $this->service->get($code, $sid);
        $this->respond(['state' => $state], 200);
    }


    public function take(string $code, string $sid, mixed $targetCardIndices, mixed $exchangeCardIds): void {
        if (!is_array($targetCardIndices) || !is_array($exchangeCardIds)) {
            http_response_code(400);
            return;
        }

        if (array_any($targetCardIndices, fn($targetCardIndex) => !is_int($targetCardIndex))) {
            http_response_code(400);
            return;
        }

        $state = $this->service->take($code, $sid, $targetCardIndices, $exchangeCardIds);
        $this->respond(['state' => $state], 200);
    }


    public function sell(string $code, string $sid, mixed $saleCardIds): void {
        if (!is_array($saleCardIds)) {
            http_response_code(400);
            return;
        }

        $state = $this->service->sell($code, $sid, $saleCardIds);
        $this->respond(['state' => $state], 200);
    }


    public function newRound(string $code, string $sid): void {
        $state = $this->service->newRound($code, $sid);
        $this->respond(['state' => $state], 200);
    }


    public function forfeit(string $code, string $sid): void {
        $state = $this->service->forfeit($code, $sid);
        $this->respond(['state' => $state], 200);
    }


    public function score(string $code): void {
        $score = $this->service->score($code);
        $this->respond(['score' => $score], 200);
    }
}
