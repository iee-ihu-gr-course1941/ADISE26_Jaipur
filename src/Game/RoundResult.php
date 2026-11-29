<?php

declare(strict_types=1);

namespace Jaipur\Game;

enum RoundResult {
    case Player1Won;
    case Draw;
    case Player2Won;
}
