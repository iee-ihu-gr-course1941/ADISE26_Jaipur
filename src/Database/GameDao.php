<?php

declare(strict_types=1);

namespace Jaipur\Database;

use InvalidArgumentException;
use mysqli;

final readonly class GameDao {
    private const array VALID_COLUMNS = [
        'code', 'player_1_sid', 'player_1_name', 'player_1_seals', 'player_2_sid', 'player_2_name', 'player_2_seals', 'forfeit_player_id',
        'config', 'round_starting_player_id', 'round_number', 'round_state'
    ];

    private const array JSON_COLUMNS = ['config', 'round_state'];

    private const array COLUMN_CHAR_LIMITS = ['player_1_name' => 255, 'player_2_name' => 255];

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


    public function insert(array $data): void {
        $configJson = json_encode($data['config'], JSON_THROW_ON_ERROR);
        $roundStateJson = ($data['round_state'] !== null) ? json_encode($data['round_state'], JSON_THROW_ON_ERROR) : null;
        $this->db->execute_query(
            'INSERT INTO games (code, player_1_sid, player_1_name, config, round_state) VALUES (?, ?, LEFT(?, ' . self::COLUMN_CHAR_LIMITS['player_1_name'] . '), ?, ?)',
            [$data['code'], $data['player_1_sid'], $data['player_1_name'], $configJson, $roundStateJson]
        );
    }


    public function read(string $code, bool $forUpdate): ?array {
        $query = $forUpdate ? 'SELECT * FROM games WHERE code = ? FOR UPDATE' : 'SELECT * FROM games WHERE code = ?';
        $fetchedState = $this->db->execute_query($query, [$code])->fetch_assoc();

        if (!$fetchedState) {
            return null;
        }

        unset($fetchedState['id']);
        $fetchedState['config'] = json_decode($fetchedState['config'], true);
        $fetchedState['round_state'] = ($fetchedState['round_state'] !== null) ? json_decode($fetchedState['round_state'], true) : null;

        return $fetchedState;
    }


    public function update(string $code, array $data): void {
        if (empty($data)) {
            throw new InvalidArgumentException('The data array must not be empty.');
        }

        $fields = [];
        foreach ($data as $column => $value) {
            if (!in_array($column, self::VALID_COLUMNS, true)) {
                throw new InvalidArgumentException("Column $column is invalid.");
            }

            if (in_array($column, self::JSON_COLUMNS, true) && $value !== null) {
                $data[$column] = json_encode($value, JSON_THROW_ON_ERROR);
            }

            $fields[] = isset(self::COLUMN_CHAR_LIMITS[$column]) ? "$column = LEFT(?, " . self::COLUMN_CHAR_LIMITS[$column] . ')' : "$column = ?";
        }

        $query = 'UPDATE games SET ' . implode(', ', $fields) . ' WHERE code = ?';
        $this->db->execute_query($query, [...array_values($data), $code]);
    }


    public function findGames(string $sid1, string $sid2): array {
        $query = 'SELECT player_1_sid, player_2_sid, forfeit_player_id, player_1_seals, player_2_seals, config
                  FROM games
                  WHERE (player_1_sid = ? AND player_2_sid = ?) OR (player_1_sid = ? AND player_2_sid = ?)';
        return $this->db->execute_query($query, [$sid1, $sid2, $sid2, $sid1])->fetch_all(MYSQLI_ASSOC);
    }
}
