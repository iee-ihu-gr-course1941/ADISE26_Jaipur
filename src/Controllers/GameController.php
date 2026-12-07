<?php

declare(strict_types=1);

namespace Jaipur\Controllers;

use Jaipur\Core\Gameplay\Game;
use Jaipur\Database\GameDao;
use mysqli;
use mysqli_sql_exception;
use TypeError;
use ValueError;
use function Jaipur\Database\connect;

// Handle the logic of game HTTP requests
final class GameController {
    private readonly mysqli $db;
    private readonly GameDao $dao;

    public function __construct() {
        $this->db = connect();
        $this->dao = new GameDao($this->db);
    }


    public function create(array $inputData): void {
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

        http_response_code(201);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['id' => $id, 'state' => $state]);
    }


    public function get(int $id): void {
        $fetchedData = $this->dao->read($id);

        if ($fetchedData === null) {
            http_response_code(404);
            return;
        }

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['data' => $fetchedData]);
    }
}
