<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

enum RoundStatus {
    case Player1Win;
    case Player2Win;
    case Draw;
    case InProgress;
}
