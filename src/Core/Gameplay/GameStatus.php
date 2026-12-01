<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

enum GameStatus: int {
    case InProgress = 0;
    case Player1Win = 1;
    case Player2Win = 2;
}
