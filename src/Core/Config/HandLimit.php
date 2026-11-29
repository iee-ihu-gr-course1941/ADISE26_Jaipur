<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

enum HandLimit: int {
    case Reduced = 5;
    case Standard = 7;
    case Extended = 9;


    public function initialDealSize(): int {
        return match ($this) {
            self::Reduced => 3,
            self::Standard => 5,
            self::Extended => 7
        };
    }
}
