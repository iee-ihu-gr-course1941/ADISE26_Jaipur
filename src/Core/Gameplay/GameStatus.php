<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

enum GameStatus {
    case Player1Win;
    case Player2Win;
    case InProgress;
}
