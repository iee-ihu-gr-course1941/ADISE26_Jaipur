<?php

declare(strict_types=1);

namespace Jaipur\Core\Zones;

use Jaipur\Core\Config\GameScale;
use Jaipur\Core\Config\MarketSize;
use Jaipur\Core\Components\Card;

final class Deck {
    public private(set) array $cards;

    public function __construct(private readonly bool $wildDeck, private readonly GameScale $gameScale, private readonly MarketSize $marketSize) {}


    public function setup(): void {
        $this->cards = [];

        // Fetch the number of copies of each card in the deck
        $cardCopies = $this->wildDeck ? $this->generateRandomCardCopies($this->gameScale, $this->marketSize) : $this->gameScale->nonRandomCardCopies();

        // Generate the cards of the deck based on the card copy numbers
        foreach (Card::cases() as $i => $card) {
            array_push($this->cards, ...array_fill(0, $cardCopies[$i], $card));
        }

        shuffle($this->cards);
    }


    public function load(array $cards): void {
        $this->cards = [];

        foreach ($cards as $card) {
            $this->cards[] = Card::from($card);
        }
    }


    // Because the Jaipur setup requires x camel cards in the starting market, regenerate the random card copies if fewer
    // than x camel cards were created
    private function generateRandomCardCopies(GameScale $gameScale, MarketSize $marketSize): array {
        $allCards = Card::cases();

        do {
            $randomCardCopies = array_fill(0, count($allCards), 0);

            for ($i = 0; $i < $gameScale->deckSize(); $i += 1) {
                $randomCard = $allCards[array_rand($allCards)];
                $randomCardCopies[$randomCard->value] += 1;
            }
        } while ($randomCardCopies[Card::Camel->value] < $marketSize->initialCamels());

        return $randomCardCopies;
    }


    // Return null if the deck is out of cards
    public function drawCard(): ?Card {
        return array_pop($this->cards);
    }

    public function drawSpecificCard(Card $targetCard): ?Card {
        $targetCardIndex = array_search($targetCard, $this->cards, true);

        if ($targetCardIndex === false) {
            return null;
        }

        return array_splice($this->cards, $targetCardIndex, 1)[0];
    }
}
