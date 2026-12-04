<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

final class Player {
    public private(set) string $name;
    public private(set) PlayerId $id;
    public private(set) int $seals; // Seals of Excellence

    public function __construct(string $name, PlayerId $id, int $seals) {
        $this->name = $name;
        $this->id = $id;
        $this->seals = $seals;
    }


    public function addSeal(): void {
        $this->seals += 1;
    }
}
