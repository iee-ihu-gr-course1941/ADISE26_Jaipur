<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

enum BestOf: int {
    case Reduced = 1;
    case Standard = 3;
    case Extended = 5;


    public function winsRequired(): int {
        return (int) ceil($this->value / 2);
    }
}
