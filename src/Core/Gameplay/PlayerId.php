<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

// Player1 is the one who plays first by default and is at the bottom of the screen
enum PlayerId: int {
    case Player1 = 1;
    case Player2 = 2;


    public function opponent(): self {
        return match ($this) {
            self::Player1 => self::Player2,
            self::Player2 => self::Player1
        };
    }
}
