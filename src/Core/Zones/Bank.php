<?php

declare(strict_types=1);

namespace Jaipur\Core\Zones;

use Jaipur\Core\Config\GameScale;
use Jaipur\Core\Config\TokenPricing;
use Jaipur\Core\Components\Token;
use Jaipur\Core\Components\TokenType;

final class Bank {
    // 2D array of all the tokens: rows = token types, columns = token values
    public private(set) array $tokens;

    public function __construct(private readonly TokenPricing $tokenPricing, private readonly GameScale $gameScale) {}


    public function setup(): void {
        $this->tokens = [];

        foreach (TokenType::cases() as $tokenType) {
            foreach ($this->gameScale->tokenValues($tokenType, $this->tokenPricing) as $tokenValue) {
                $this->tokens[$tokenType->value][] = new Token($tokenType, $tokenValue);
            }
        }

        shuffle($this->tokens[TokenType::Bonus_3->value]);
        shuffle($this->tokens[TokenType::Bonus_4->value]);
        shuffle($this->tokens[TokenType::Bonus_5->value]);
    }


    public function load(array $tokens): void {
        $this->tokens = [];

        foreach ($tokens as $currentTypeIndex => $currentTypeTokens) {
            $this->tokens[$currentTypeIndex] = [];
            foreach ($currentTypeTokens as $tokenValue) {
                $this->tokens[$currentTypeIndex][] = new Token(TokenType::from($currentTypeIndex), $tokenValue);
            }
        }
    }


    // Return null if this goods token is depleted
    public function takeToken(TokenType $tokenType): ?Token {
        return array_pop($this->tokens[$tokenType->value]);
    }


    public function countDepletedGoodsTokens(): int {
        $count = 0;
        foreach (TokenType::cases() as $tokenType) {
            if ($tokenType->isGood() && empty($this->tokens[$tokenType->value])) {
                $count += 1;
            }
        }

        return $count;
    }
}
