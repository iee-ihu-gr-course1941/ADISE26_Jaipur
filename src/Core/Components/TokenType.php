<?php

declare(strict_types=1);

namespace Jaipur\Core\Components;

enum TokenType: int {
    case Leather = Card::Leather->value;
    case Spice = Card::Spice->value;
    case Cloth = Card::Cloth->value;
    case Silver = Card::Silver->value;
    case Gold = Card::Gold->value;
    case Diamond = Card::Diamond->value;
    case Camel = Card::Camel->value;
    case Bonus3 = 7;
    case Bonus4 = 8;
    case Bonus5 = 9;


    public function isGood(): bool {
        return match ($this) {
            self::Leather, self::Spice, self::Cloth, self::Silver, self::Gold, self::Diamond => true,
            self::Camel, self::Bonus3, self::Bonus4, self::Bonus5 => false
        };
    }


    public function isBonus(): bool {
        return match ($this) {
            self::Bonus3, self::Bonus4, self::Bonus5 => true,
            self::Leather, self::Spice, self::Cloth, self::Silver, self::Gold, self::Diamond, self::Camel => false
        };
    }


    public static function bonusForSaleCount(int $cardCount): ?self {
        return match (true) {
            $cardCount === 3 => self::Bonus3,
            $cardCount === 4 => self::Bonus4,
            $cardCount >= 5 => self::Bonus5,
            default => null,
        };
    }
}
