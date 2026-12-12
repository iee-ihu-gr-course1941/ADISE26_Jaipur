<?php

declare(strict_types=1);

namespace Jaipur\Services;

enum GameError {
    case InvalidInput;
    case NotAllowed;
    case DoesNotExist;
    case InvalidState;
    case IllegalMove;
}
