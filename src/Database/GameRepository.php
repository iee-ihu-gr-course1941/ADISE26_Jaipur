<?php

declare(strict_types=1);

namespace Jaipur\Database;

class GameRepository {
    public function createTable(): void {
        $db = connect();

        $query = <<<'SQL'
            INSERT INTO games (player_1_name, player_2_name, round_state)
            VALUES ('Player 1', 'Player 2',
                '{
                    "deck": [1, 3, 2, 4, 1],
                    "bank": {
                        "1": [5, 5, 5, 7, 7],
                        "2": [5, 5, 5, 6, 6],
                        "3": [5, 5, 5, 5, 5],
                        "4": [1, 1, 2, 2, 3, 3, 5, 5],
                        "5": [1, 1, 2, 2, 3, 3, 5, 5],
                        "6": [5],
                        "7": [2, 1, 3, 2, 1, 3, 2],
                        "8": [5, 4, 6, 4, 6, 5],
                        "9": [9, 8, 10, 8, 10]
                    },
                    "market": [2, 3, 2, 1, 1],
                    "players": {
                        "1": {
                            "hand": [1, 4, 6, 6, 5],
                            "herd": 2,
                            "tokens": [
                                { "type": "6", "value": 4 },
                                { "type": "bonus_3", "value": 2 }
                            ]
                        },
                        "2": {
                            "hand": [2, 3, 5, 6, 6],
                            "herd": 0,
                            "tokens": []
                        }
                    },
                    "turn": 2,
                    "round_status": 0
                }'
            );
        SQL;

        // $db->query($query);

        $db->close();
    }
}
