<?php

declare(strict_types=1);

namespace Jaipur\Core\Zones;

use Jaipur\Core\Config\MarketSize;
use Jaipur\Core\Components\Card;
use LogicException;

final class Market {
    public private(set) array $cards;

    // Initialize the market with the required starting camel and remaining cards
    public function __construct(private readonly MarketSize $marketSize, private readonly Deck $deck) {}


    public function setup(): void {
        $this->cards = [];

        for ($i = 0; $i < $this->marketSize->value; $i += 1) {
            if ($i < $this->marketSize->initialCamels()) {
                $this->cards[] = $this->deck->drawSpecificCard(Card::Camel);
            }

            else {
                $this->cards[] = $this->deck->drawCard();
            }
        }
    }


    public function load(array $cards): void {
        $this->cards = [];

        foreach ($cards as $card) {
            $this->cards[] = Card::from($card);
        }
    }


    // Referencing by index because the market cards are fixed positional slots on the table
    public function removeCard(int $targetIndex): Card {
        if (!isset($this->cards[$targetIndex])) {
            throw new LogicException("Market slot $targetIndex is invalid or empty.");
        }

        $targetCard = $this->cards[$targetIndex];
        $this->cards[$targetIndex] = null;
        return $targetCard;
    }


    public function addCard(Card $card, int $targetIndex): void {
        if (isset($this->cards[$targetIndex])) {
            throw new LogicException("Cannot add $card->name. Slot $targetIndex is already occupied.");
        }

        $this->cards[$targetIndex] = $card;
    }
}
