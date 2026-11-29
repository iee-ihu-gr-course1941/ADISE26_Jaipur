<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

enum RoundResult {
    case Player1Win;
    case Draw;
    case Player2Win;
}
