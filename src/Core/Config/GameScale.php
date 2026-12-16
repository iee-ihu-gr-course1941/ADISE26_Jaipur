<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\TokenType;

// Change deck size, tokens also have to get scaled appropriately
enum GameScale: int {
    case Standard = 0;
    case Reduced = 1;
    case Extended = 2;


    public function deckSize(): int {
        return match ($this) {
            self::Standard => 55,
            self::Reduced => 42,
            self::Extended => 68
        };
    }


    public function maxRowTokens(): int {
        return max(array_map(
            fn (TokenType $tokenType): int => count($this->tokenValues($tokenType, TokenPricing::Standard)),
            TokenType::cases()
        ));
    }


    public function nonRandomCardCopies(): array {
        return match ($this) {
            self::Standard => [
                Card::Leather->value => 10,
                Card::Spice->value => 8,
                Card::Cloth->value => 8,
                Card::Silver->value => 6,
                Card::Gold->value => 6,
                Card::Diamond->value => 6,
                Card::Camel->value => 11
            ],

            self::Reduced => [
                Card::Leather->value => 7,
                Card::Spice->value => 6,
                Card::Cloth->value => 6,
                Card::Silver->value => 5,
                Card::Gold->value => 5,
                Card::Diamond->value => 5,
                Card::Camel->value => 8
            ],

            self::Extended => [
                Card::Leather->value => 13,
                Card::Spice->value => 10,
                Card::Cloth->value => 10,
                Card::Silver->value => 7,
                Card::Gold->value => 7,
                Card::Diamond->value => 7,
                Card::Camel->value => 14,
            ]
        };
    }


    // In a reduced/extended game scale, the tokens need to be scaled to keep them from either never running out or always
    // running out. There is always one fewer token than the number of cards, except in the wild deck variant. Because that
    // deck is randomly populated, the tokens are still scaled based on the game scale rather than the card count to avoid
    // revealing the deck's distribution. The reduced variant reduces the lowest-value goods tokens, the extended variant
    // extends the highest-value ones. For the bonus tokens, the goal is to keep the average bonus payout the same. The
    // camel token doesn't get scaled because an alternative texture doesn't exist
    private function goodsTokenValues(TokenType $tokenType): array {
        return match ($this) {
            self::Standard => match ($tokenType) {
                TokenType::Leather => [1, 1, 1, 1, 1, 1, 2, 3, 4],
                TokenType::Spice, TokenType::Cloth => [1, 1, 2, 2, 3, 3, 5],
                TokenType::Silver => [5, 5, 5, 5, 5],
                TokenType::Gold => [5, 5, 5, 6, 6],
                TokenType::Diamond => [5, 5, 5, 7, 7]
            },

            self::Reduced => match ($tokenType) {
                TokenType::Leather => [1, 1, 1, 2, 3, 4],
                TokenType::Spice, TokenType::Cloth => [2, 2, 3, 3, 5],
                TokenType::Silver => [5, 5, 5, 5],
                TokenType::Gold => [5, 5, 6, 6],
                TokenType::Diamond => [5, 5, 7, 7]
            },

            self::Extended => match ($tokenType) {
                TokenType::Leather => [1, 1, 1, 1, 1, 1, 2, 3, 4, 4, 4, 4],
                TokenType::Spice, TokenType::Cloth => [1, 1, 2, 2, 3, 3, 5, 5, 5],
                TokenType::Silver => [5, 5, 5, 5, 5, 5],
                TokenType::Gold => [5, 5, 5, 6, 6, 6],
                TokenType::Diamond => [5, 5, 5, 7, 7, 7]
            },
        };
    }

    private function bonusTokenValues(TokenType $tokenType): array {
        return match ($this) {
            self::Standard => match ($tokenType) {
                TokenType::Bonus3 => [1, 1, 2, 2, 2, 3, 3],
                TokenType::Bonus4 => [4, 4, 5, 5, 6, 6],
                TokenType::Bonus5 => [8, 8, 9, 10, 10]
            },

            self::Reduced => match ($tokenType) {
                TokenType::Bonus3 => [1, 2, 2, 2, 3],
                TokenType::Bonus4 => [4, 5, 5, 6],
                TokenType::Bonus5 => [8, 9, 10]
            },

            self::Extended => match ($tokenType) {
                TokenType::Bonus3 => [1, 1, 1, 2, 2, 2, 3, 3, 3],
                TokenType::Bonus4 => [4, 4, 4, 5, 5, 6, 6, 6],
                TokenType::Bonus5 => [8, 8, 9, 9, 9, 10, 10]
            },
        };
    }

    public function tokenValues(TokenType $tokenType, TokenPricing $tokenPricing): array {
        return match ($tokenType) {
            TokenType::Camel => [5],
            TokenType::Bonus3, TokenType::Bonus4, TokenType::Bonus5 => $this->bonusTokenValues($tokenType),
            default => match ($tokenPricing) {
                TokenPricing::Standard => $this->goodsTokenValues($tokenType),
                TokenPricing::Reverse => array_reverse($this->goodsTokenValues($tokenType)),
                TokenPricing::Fixed => match ($this) {
                    self::Reduced => match ($tokenType) {
                        TokenType::Leather => [1, 1, 1, 1, 1, 1],
                        TokenType::Spice => [2, 2, 2, 2, 2],
                        TokenType::Cloth => [3, 3, 3, 3, 3],
                        TokenType::Silver => [5, 5, 5, 5],
                        TokenType::Gold => [6, 6, 6, 6],
                        TokenType::Diamond => [7, 7, 7, 7]
                    },

                    self::Standard => match ($tokenType) {
                        TokenType::Leather => [1, 1, 1, 1, 1, 1, 1, 1, 1],
                        TokenType::Spice => [2, 2, 2, 2, 2, 2, 2],
                        TokenType::Cloth => [3, 3, 3, 3, 3, 3, 3],
                        TokenType::Silver => [5, 5, 5, 5, 5],
                        TokenType::Gold => [6, 6, 6, 6, 6],
                        TokenType::Diamond => [7, 7, 7, 7, 7]
                    },

                    self::Extended => match ($tokenType) {
                        TokenType::Leather => [1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1],
                        TokenType::Spice => [2, 2, 2, 2, 2, 2, 2, 2, 2],
                        TokenType::Cloth => [3, 3, 3, 3, 3, 3, 3, 3, 3],
                        TokenType::Silver => [5, 5, 5, 5, 5, 5],
                        TokenType::Gold => [6, 6, 6, 6, 6, 6],
                        TokenType::Diamond => [7, 7, 7, 7, 7, 7]
                    },
                },
            },
        };
    }
}
