<?php

declare(strict_types=1);

namespace Jaipur\Game;

use Jaipur\Game\Config\Config;
use Jaipur\Game\Core\Card;
use Jaipur\Game\Core\TokenType;
use Jaipur\Game\Zones\Bank;
use Jaipur\Game\Zones\Deck;
use Jaipur\Game\Zones\Market;
use Jaipur\Game\Zones\Player;

class Round {
    public private(set) Deck $deck;
    public private(set) Bank $bank;
    public private(set) Market $market;
    public private(set) Player $player1;
    public private(set) Player $player2;
    public private(set) bool $player1Turn = true;
    private readonly int $handLimit;

    public function __construct(Config $config) {
        $this->deck = new Deck($config->wildDeck, $config->gameScale, $config->marketSize);
        $this->bank = new Bank($config->tokenPricing, $config->gameScale);
        $this->market = new Market($config->marketSize, $this->deck);
        $this->player1 = new Player($config->handLimit, $this->deck);
        $this->player2 = new Player($config->handLimit, $this->deck);
        $this->handLimit = $config->handLimit->value;
    }


    private function takeCardFromMarket(int $targetCardIndex, Player $player): void {
        $cardTaken = $this->market->takeCard($targetCardIndex);
        $player->addCard($cardTaken);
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
        // The player with the most camels in their herd receives the camel token
        $herdCountPlayer1 = count($this->player1->herd);
        $herdCountPlayer2 = count($this->player2->herd);
        if ($herdCountPlayer1 > $herdCountPlayer2) {
            $this->player1->addToken($this->bank->takeToken(TokenType::Camel));
        }

        else if ($herdCountPlayer2 > $herdCountPlayer1) {
            $this->player2->addToken($this->bank->takeToken(TokenType::Camel));
        }

        $scorePlayer1 = $this->player1->score();
        $scorePlayer2 = $this->player2->score();

        if ($scorePlayer1 > $scorePlayer2) {
            return RoundResult::Player1Won;
        }

        else if ($scorePlayer2 > $scorePlayer1) {
            return RoundResult::Player2Won;
        }

        // In the case of a tie, the player with the most bonus tokens takes the seal. If the players are still tied, the
        // one with the most goods tokens takes the seal
        else {
            $bonusTokenCountPlayer1 = 0;
            $goodsTokenCountPlayer1 = 0;
            foreach ($this->player1->tokens as $token) {
                if ($token->type->isBonus()) {
                    $bonusTokenCountPlayer1 += 1;
                }

                else if ($token->type->isGood()) {
                    $goodsTokenCountPlayer1 += 1;
                }
            }

            $bonusTokenCountPlayer2 = 0;
            $goodsTokenCountPlayer2 = 0;
            foreach ($this->player2->tokens as $token) {
                if ($token->type->isBonus()) {
                    $bonusTokenCountPlayer2 += 1;
                }

                else if ($token->type->isGood()) {
                    $goodsTokenCountPlayer2 += 1;
                }
            }

            if ($bonusTokenCountPlayer1 > $bonusTokenCountPlayer2) {
                return RoundResult::Player1Won;
            }

            else if ($bonusTokenCountPlayer2 > $bonusTokenCountPlayer1) {
                return RoundResult::Player2Won;
            }

            else if ($goodsTokenCountPlayer1 > $goodsTokenCountPlayer2) {
                return RoundResult::Player1Won;
            }

            else if ($goodsTokenCountPlayer2 > $goodsTokenCountPlayer1) {
                return RoundResult::Player2Won;
            }

            else {
                return RoundResult::Draw;
            }
        }
    }


    // $targetCardIndices = the indices of the market cards that the user selected to take, $exchangeCards = the cards in
    // the player's hand/herd that they selected to exchange
    public function takeAction(array $targetCardIndices, array $exchangeCards): ActionReturn {
        if (empty($targetCardIndices)) {
            return ActionReturn::NoSelection;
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
            return ActionReturn::MixedMarketTake;
        }

        $player = ($this->player1Turn) ? $this->player1 : $this->player2;
        $remainingHandCapacity = $this->handLimit - count($player->hand);

        // Take all the camel cards (the array targetCardIndices is expected to hold the indices of all the camel cards
        // in the market)
        if ($onlyCamels) {
            if (count($exchangeCards) !== 0) {
                return ActionReturn::ExchangeNotAllowed;
            }

            $camelIndices = array_keys($this->market->cards, Card::Camel, true);
            foreach ($camelIndices as $camelIndex) {
                $this->takeCardFromMarket($camelIndex, $player);
            }

            if (!$this->refillMarket($camelIndices)) {
                return ActionReturn::SuccessRoundOver;
            }
        }

        // Take a single good
        else if (count($targetCardIndices) === 1) {
            if (count($exchangeCards) !== 0) {
                return ActionReturn::ExchangeNotAllowed;
            }

            if ($remainingHandCapacity === 0) {
                return ActionReturn::HandLimitExceeded;
            }

            $this->takeCardFromMarket($targetCardIndices[0], $player);

            if (!$this->refillMarket($targetCardIndices)) {
                return ActionReturn::SuccessRoundOver;
            }
        }

        // Exchange several cards between the market and the player
        else if (count($targetCardIndices) === count($exchangeCards)) {
            // Exchanging with camel cards increases the hand size
            $camelCardsExchanged = count(array_keys($exchangeCards, Card::Camel, true));
            if ($camelCardsExchanged > $remainingHandCapacity) {
                return ActionReturn::HandLimitExceeded;
            }

            if (array_any($targetCards, fn ($targetCard) => in_array($targetCard, $exchangeCards, true))) {
                return ActionReturn::SameGoodExchange;
            }

            foreach ($targetCardIndices as $i => $targetCardIndex) {
                $cardTaken = $this->market->takeCard($targetCardIndex);
                $player->addCard($cardTaken);

                $cardExchanged = $player->takeCard($exchangeCards[$i]);
                $this->market->addCard($cardExchanged, $targetCardIndex);
            }
        }

        else {
            return ActionReturn::ExchangeCountMismatch;
        }

        $this->player1Turn = !$this->player1Turn;
        return ActionReturn::Success;
    }


    public function saleAction(array $saleCards): ActionReturn {
        if (empty($saleCards)) {
            return ActionReturn::NoSelection;
        }

        if (count(array_unique($saleCards, SORT_REGULAR)) !== 1) {
            return ActionReturn::MultipleGoodsSale;
        }

        if ($saleCards[0] === Card::Camel) {
            return ActionReturn::CamelSaleNotAllowed;
        }

        if (count($saleCards) < $saleCards[0]->minimumSaleQuantity()) {
            return ActionReturn::InvalidSaleQuantity;
        }

        $player = ($this->player1Turn) ? $this->player1 : $this->player2;

        $tokenType = TokenType::from($saleCards[0]->value);
        foreach ($saleCards as $saleCard) {
            $player->takeCard($saleCard);
            $tokenRewarded = $this->bank->takeToken($tokenType);
            if ($tokenRewarded !== null) $player->addToken($tokenRewarded);
        }

        $bonusTokenType = TokenType::bonusForSaleCount(count($saleCards));
        $bonusTokenRewarded = ($bonusTokenType !== null) ? $this->bank->takeToken($bonusTokenType) : null;
        if ($bonusTokenRewarded !== null) $player->addToken($bonusTokenRewarded);

        if ($this->bank->countDepletedGoodsTokens() === 3) return ActionReturn::SuccessRoundOver;

        $this->player1Turn = !$this->player1Turn;
        return ActionReturn::Success;
    }
}
