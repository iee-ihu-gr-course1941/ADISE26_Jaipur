<?php

declare(strict_types=1);

namespace Jaipur\Database;

use InvalidArgumentException;
use mysqli;

final readonly class GameDao {
    public function __construct(private mysqli $db) {}


    public function insert(array $exportedData): void {
        $roundStateJson = json_encode($exportedData['round_state'], JSON_THROW_ON_ERROR);
        $this->db->execute_query(
            'INSERT INTO games (player_1_name, player_2_name, round_state) VALUES (?, ?, ?)',
            [$exportedData['player_1_name'], $exportedData['player_2_name'], $roundStateJson]
        );
    }


    public function read(int $id): ?array {
        $fetchedData = $this->db->execute_query('SELECT * FROM games WHERE id = ?', [$id])->fetch_assoc();

        if (!$fetchedData) {
            return null;
        }

        unset($fetchedData['id']);
        $fetchedData['round_state'] = json_decode($fetchedData['round_state'], true);

        return $fetchedData;
    }


    public function update(string $targetColumn, array|string|int $targetColumnData, int $id): void {
        if (!in_array($targetColumn, ['player_1_name', 'player_1_seals', 'player_2_name', 'player_2_seals', 'round_state'], true)) {
            throw new InvalidArgumentException("Column $targetColumn is invalid.");
        }

        if ($targetColumn === 'round_state') {
            $targetColumnData = json_encode($targetColumnData, JSON_THROW_ON_ERROR);
        }

        $this->db->execute_query("UPDATE games SET $targetColumn = ? WHERE id = ?", [$targetColumnData, $id]);
    }
}
