<?php

declare(strict_types=1);

namespace Jaipur\Database;

use InvalidArgumentException;
use mysqli;

final readonly class GameDao {
    private const array VALID_COLUMNS = [
        'player_1_sid', 'player_1_name', 'player_1_seals', 'player_2_sid', 'player_2_name', 'player_2_seals', 'config',
        'round_starting_player_id', 'round_state',
    ];

    private const array JSON_COLUMNS = ['config', 'round_state'];

    public function __construct(private mysqli $db) {}


    public function runInTransaction(callable $callback): mixed {
        $this->db->begin_transaction();
        $committed = false;

        try {
            $result = $callback();
            $this->db->commit();
            $committed = true;
            return $result;
        }

        finally {
            if (!$committed) {
                $this->db->rollback();
            }
        }
    }


    public function insert(array $data): int {
        $configJson = json_encode($data['config'], JSON_THROW_ON_ERROR);
        $roundStateJson = ($data['round_state'] !== null) ? json_encode($data['round_state'], JSON_THROW_ON_ERROR) : null;
        $this->db->execute_query(
            'INSERT INTO games (player_1_name, player_1_sid, config, round_state) VALUES (?, ?, ?, ?)',
            [$data['player_1_name'], $data['player_1_sid'], $configJson, $roundStateJson]
        );

        return $this->db->insert_id;
    }


    public function read(int $id, bool $forUpdate): ?array {
        $query = $forUpdate ? 'SELECT * FROM games WHERE id = ? FOR UPDATE' : 'SELECT * FROM games WHERE id = ?';
        $fetchedData = $this->db->execute_query($query, [$id])->fetch_assoc();

        if (!$fetchedData) {
            return null;
        }

        unset($fetchedData['id']);
        $fetchedData['config'] = json_decode($fetchedData['config'], true);
        $fetchedData['round_state'] = ($fetchedData['round_state'] !== null) ? json_decode($fetchedData['round_state'], true) : null;

        return $fetchedData;
    }


    public function update(array $data, int $id): void {
        if (empty($data)) {
            throw new InvalidArgumentException('The data array must not be empty.');
        }

        foreach ($data as $column => $value) {
            if (!in_array($column, self::VALID_COLUMNS, true)) {
                throw new InvalidArgumentException("Column $column is invalid.");
            }

            if (in_array($column, self::JSON_COLUMNS, true) && $value !== null) {
                $data[$column] = json_encode($value, JSON_THROW_ON_ERROR);
            }
        }

        $query = 'UPDATE games SET ' . implode(' = ?, ', array_keys($data)) . ' = ? WHERE id = ?';
        $this->db->execute_query($query, [...array_values($data), $id]);
    }
}
