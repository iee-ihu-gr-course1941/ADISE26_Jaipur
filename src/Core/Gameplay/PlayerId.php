<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

// Player1 is the user who created the lobby, they play first by default, Player2 is the one who joins
enum PlayerId: int {
    case Spectator = 0;
    case Player1 = 1;
    case Player2 = 2;


    public function opponent(): self {
        return match ($this) {
            self::Player1 => self::Player2,
            self::Player2 => self::Player1
        };
    }
}
