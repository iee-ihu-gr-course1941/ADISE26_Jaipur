<?php

declare(strict_types=1);

namespace Jaipur\Core\Zones;

use Jaipur\Core\Components\TokenType;
use Jaipur\Core\Config\HandLimit;
use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\Token;
use LogicException;

final class PlayerArea {
    public private(set) array $hand; // Non camel cards
    public private(set) array $herd; // Camel cards
    public private(set) array $tokens;

    public function __construct(private readonly HandLimit $handLimit, private readonly Deck $deck) {}


    public function setup(): void {
        $this->hand = [];
        $this->herd = [];
        $this->tokens = [];

        for ($i = 0; $i < $this->handLimit->initialDealSize(); $i += 1) {
            $card = $this->deck->drawCard();
            $this->addCard($card);
        }
    }


    public function load(array $playerData): void {
        $this->hand = [];
        $this->herd = [];
        $this->tokens = [];

        foreach ($playerData['hand'] as $card) {
            $this->hand[] = Card::from($card);
        }

        for ($i = 0; $i < $playerData['herd']; $i += 1) {
            $this->herd[] = Card::Camel;
        }

        foreach ($playerData['tokens'] as $token) {
            $this->tokens[] = new Token(TokenType::from($token['type']), $token['value']);
        }
    }


    // Referencing by card because a player's hand is an unordered collection where only the card type matters
    public function removeCard(Card $targetCard): Card {
        if ($targetCard === Card::Camel) {
            if (empty($this->herd)) {
                throw new LogicException('No Camel card to take.');
            }

            return array_pop($this->herd);
        }

        $targetCardIndex = array_search($targetCard, $this->hand, true);

        if ($targetCardIndex === false) {
            throw new LogicException("No $targetCard->name card to take.");
        }

        return array_splice($this->hand, $targetCardIndex, 1)[0];
    }


    public function addCard(Card $card): void {
        if ($card === Card::Camel) {
            $this->herd[] = $card;
        }

        else if (count($this->hand) === $this->handLimit->value) {
            throw new LogicException("Cannot add $card->name. Hand is already full.");
        }

        else {
            $this->hand[] = $card;
        }
    }


    public function addToken(Token $token): void {
        $this->tokens[] = $token;
    }


    public function score(): int {
        return array_sum(array_column($this->tokens, 'value'));
    }
}
