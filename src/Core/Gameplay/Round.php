<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\TokenType;
use Jaipur\Core\Config\GameScale;
use Jaipur\Core\Config\HandLimit;
use Jaipur\Core\Config\MarketSize;
use Jaipur\Core\Config\TokenPricing;
use Jaipur\Core\Zones\Bank;
use Jaipur\Core\Zones\Deck;
use Jaipur\Core\Zones\Market;
use Jaipur\Core\Zones\PlayerArea;

class Round {
    public private(set) Deck $deck;
    public private(set) Bank $bank;
    public private(set) Market $market;
    public private(set) array $playerAreas;
    public private(set) PlayerId $turn = PlayerId::Player1;

    public function __construct(bool $wildDeck, GameScale $gameScale, TokenPricing $tokenPricing, MarketSize $marketSize, private readonly HandLimit $handLimit) {
        $this->deck = new Deck($wildDeck, $gameScale, $marketSize);
        $this->bank = new Bank($tokenPricing, $gameScale);
        $this->market = new Market($marketSize, $this->deck);

        $this->playerAreas = [
            PlayerId::Player1->value => new PlayerArea($handLimit, $this->deck),
            PlayerId::Player2->value => new PlayerArea($handLimit, $this->deck),
        ];
    }


    private function takeCardFromMarket(int $targetCardIndex, PlayerArea $playerArea): void {
        $cardTaken = $this->market->takeCard($targetCardIndex);
        $playerArea->addCard($cardTaken);
    }


    // true = success, false = the deck is out of cards
    private function refillMarket(array $indices): bool {
        foreach ($indices as $index) {
            $drawnCard = $this->deck->drawCard();

            if ($drawnCard === null) {
                return false;
            }

            $this->market->addCard($drawnCard, $index);
        }

        return true;
    }


    public function triggerRoundOverSequence() : RoundResult {
        $playerArea1 = $this->playerAreas[PlayerId::Player1->value];
        $playerArea2 = $this->playerAreas[PlayerId::Player2->value];

        // The player area with the most camels in their herd receives the camel token
        $herdCountPlayerArea1 = count($playerArea1->herd);
        $herdCountPlayerArea2 = count($playerArea2->herd);
        if ($herdCountPlayerArea1 > $herdCountPlayerArea2) {
            $playerArea1->addToken($this->bank->takeToken(TokenType::Camel));
        }

        else if ($herdCountPlayerArea2 > $herdCountPlayerArea1) {
            $playerArea2->addToken($this->bank->takeToken(TokenType::Camel));
        }

        $scorePlayerArea1 = $playerArea1->score();
        $scorePlayerArea2 = $playerArea2->score();

        if ($scorePlayerArea1 > $scorePlayerArea2) {
            return RoundResult::Player1Win;
        }

        else if ($scorePlayerArea2 > $scorePlayerArea1) {
            return RoundResult::Player2Win;
        }

        // In the case of a tie, the player area with the most bonus tokens takes the seal. If the player areas are still
        // tied, the one with the most goods tokens takes the seal
        else {
            $bonusTokenCountPlayerArea1 = 0;
            $goodsTokenCountPlayerArea1 = 0;
            foreach ($playerArea1->tokens as $token) {
                if ($token->type->isBonus()) {
                    $bonusTokenCountPlayerArea1 += 1;
                }

                else if ($token->type->isGood()) {
                    $goodsTokenCountPlayerArea1 += 1;
                }
            }

            $bonusTokenCountPlayerArea2 = 0;
            $goodsTokenCountPlayerArea2 = 0;
            foreach ($playerArea2->tokens as $token) {
                if ($token->type->isBonus()) {
                    $bonusTokenCountPlayerArea2 += 1;
                }

                else if ($token->type->isGood()) {
                    $goodsTokenCountPlayerArea2 += 1;
                }
            }

            if ($bonusTokenCountPlayerArea1 > $bonusTokenCountPlayerArea2) {
                return RoundResult::Player1Win;
            }

            else if ($bonusTokenCountPlayerArea2 > $bonusTokenCountPlayerArea1) {
                return RoundResult::Player2Win;
            }

            else if ($goodsTokenCountPlayerArea1 > $goodsTokenCountPlayerArea2) {
                return RoundResult::Player1Win;
            }

            else if ($goodsTokenCountPlayerArea2 > $goodsTokenCountPlayerArea1) {
                return RoundResult::Player2Win;
            }

            else {
                return RoundResult::Draw;
            }
        }
    }


    // $targetCardIndices = the indices of the market cards that the user selected to take, $exchangeCards = the cards in
    // the user's hand/herd that they selected to exchange
    public function takeAction(array $targetCardIndices, array $exchangeCards): RoundActionReturn {
        if (empty($targetCardIndices)) {
            return RoundActionReturn::NoSelection;
        }

        $targetCards = [];
        foreach ($targetCardIndices as $targetCardIndex) {
            $targetCards[] = $this->market->cards[$targetCardIndex];
        }

        // Check if the target cards include only goods or camels
        $onlyGoods = true;
        $onlyCamels = true;
        foreach ($targetCards as $targetCard) {
            if ($targetCard->isGood()) {
                $onlyCamels = false;
            }

            else {
                $onlyGoods = false;
            }
        }

        if (!$onlyGoods && !$onlyCamels) {
            return RoundActionReturn::MixedMarketTake;
        }

        $playerArea = $this->playerAreas[$this->turn->value];
        $remainingHandCapacity = $this->handLimit->value - count($playerArea->hand);

        // Take all the camel cards (the array targetCardIndices is expected to hold the indices of all the camel cards
        // in the market)
        if ($onlyCamels) {
            if (count($exchangeCards) !== 0) {
                return RoundActionReturn::ExchangeNotAllowed;
            }

            $camelIndices = array_keys($this->market->cards, Card::Camel, true);
            foreach ($camelIndices as $camelIndex) {
                $this->takeCardFromMarket($camelIndex, $playerArea);
            }

            if (!$this->refillMarket($camelIndices)) return RoundActionReturn::SuccessRoundOver;
        }

        // Take a single good
        else if (count($targetCardIndices) === 1) {
            if (count($exchangeCards) !== 0) {
                return RoundActionReturn::ExchangeNotAllowed;
            }

            if ($remainingHandCapacity === 0) {
                return RoundActionReturn::HandLimitExceeded;
            }

            $this->takeCardFromMarket($targetCardIndices[0], $playerArea);

            if (!$this->refillMarket($targetCardIndices)) return RoundActionReturn::SuccessRoundOver;
        }

        // Exchange several cards between the market and the player area
        else if (count($targetCardIndices) === count($exchangeCards)) {
            // Exchanging with camel cards increases the hand size
            $camelCardsExchanged = count(array_keys($exchangeCards, Card::Camel, true));
            if ($camelCardsExchanged > $remainingHandCapacity) {
                return RoundActionReturn::HandLimitExceeded;
            }

            if (array_any($targetCards, fn ($targetCard) => in_array($targetCard, $exchangeCards, true))) {
                return RoundActionReturn::SameGoodExchange;
            }

            foreach ($targetCardIndices as $i => $targetCardIndex) {
                $cardTaken = $this->market->takeCard($targetCardIndex);
                $playerArea->addCard($cardTaken);

                $cardExchanged = $playerArea->takeCard($exchangeCards[$i]);
                $this->market->addCard($cardExchanged, $targetCardIndex);
            }
        }

        else {
            return RoundActionReturn::ExchangeCountMismatch;
        }

        $this->turn = $this->turn->opponent();
        return RoundActionReturn::Success;
    }


    public function saleAction(array $saleCards): RoundActionReturn {
        if (empty($saleCards)) {
            return RoundActionReturn::NoSelection;
        }

        if (count(array_unique($saleCards, SORT_REGULAR)) !== 1) {
            return RoundActionReturn::MultipleGoodsSale;
        }

        if ($saleCards[0] === Card::Camel) {
            return RoundActionReturn::CamelSaleNotAllowed;
        }

        if (count($saleCards) < $saleCards[0]->minimumSaleQuantity()) {
            return RoundActionReturn::InvalidSaleQuantity;
        }

        $playerArea = $this->playerAreas[$this->turn->value];

        $tokenType = TokenType::from($saleCards[0]->value);
        foreach ($saleCards as $saleCard) {
            $playerArea->takeCard($saleCard);
            $tokenRewarded = $this->bank->takeToken($tokenType);
            if ($tokenRewarded !== null) $playerArea->addToken($tokenRewarded);
        }

        $bonusTokenType = TokenType::bonusForSaleCount(count($saleCards));
        $bonusTokenRewarded = ($bonusTokenType !== null) ? $this->bank->takeToken($bonusTokenType) : null;
        if ($bonusTokenRewarded !== null) $playerArea->addToken($bonusTokenRewarded);

        if ($this->bank->countDepletedGoodsTokens() === 3) return RoundActionReturn::SuccessRoundOver;

        $this->turn = $this->turn->opponent();
        return RoundActionReturn::Success;
    }
}
