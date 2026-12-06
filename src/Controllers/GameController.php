<?php

declare(strict_types=1);

namespace Jaipur\Controllers;

use Jaipur\Core\Gameplay\Game;
use Jaipur\Database\GameDao;
use mysqli;
use function Jaipur\Database\connect;

final class GameController {
    private readonly mysqli $db;
    private readonly GameDao $dao;
    private readonly Game $game;

    public function __construct(int $id) {
        $this->db = connect();
        $this->dao = new GameDao($this->db);
        $fetchedData = $this->dao->read($id);
        $this->game = new Game($fetchedData['player_1_name'], $fetchedData['player_2_name'], $fetchedData['config']);
    }


    public function start(): void {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true]);
    }
}
