<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

use Jaipur\Core\Components\Card;
use Jaipur\Core\Components\Token;
use Jaipur\Core\Components\TokenType;
use Jaipur\Core\Config\GameScale;
use Jaipur\Core\Config\HandLimit;
use Jaipur\Core\Config\MarketSize;
use Jaipur\Core\Config\TokenPricing;
use Jaipur\Core\Zones\Bank;
use Jaipur\Core\Zones\Deck;
use Jaipur\Core\Zones\Market;
use Jaipur\Core\Zones\PlayerArea;

// The class represents a single Jaipur round
final class Round {
    private Deck $deck;
    private Bank $bank;
    private Market $market;
    private array $playerAreas;
    public private(set) PlayerId $turnPlayerId;
    public private(set) RoundStatus $status = RoundStatus::InProgress;

    public function __construct(private readonly bool $wildDeck, private readonly GameScale $gameScale, private readonly TokenPricing $tokenPricing, private readonly MarketSize $marketSize, private readonly HandLimit $handLimit) {
        $this->deck = new Deck($this->wildDeck, $this->gameScale, $this->marketSize);
        $this->bank = new Bank($this->tokenPricing, $this->gameScale);
        $this->market = new Market($this->marketSize, $this->deck);
        $this->playerAreas = [
            PlayerId::Player1->value => new PlayerArea($this->handLimit, $this->deck),
            PlayerId::Player2->value => new PlayerArea($this->handLimit, $this->deck),
        ];
    }


    public function setup(PlayerId $startingPlayerId): void {
        $this->deck->setup();
        $this->bank->setup();
        $this->market->setup();
        $this->playerAreas[PlayerId::Player1->value]->setup();
        $this->playerAreas[PlayerId::Player2->value]->setup();
        $this->turnPlayerId = $startingPlayerId;
    }


    public function load(array $stateData): void {
        $this->deck->load($stateData['deck']);
        $this->bank->load($stateData['bank']);
        $this->market->load($stateData['market']);
        $this->playerAreas[PlayerId::Player1->value]->load($stateData['playerAreas'][PlayerId::Player1->value]);
        $this->playerAreas[PlayerId::Player2->value]->load($stateData['playerAreas'][PlayerId::Player2->value]);
        $this->turnPlayerId = PlayerId::from($stateData['turnPlayerId']);
        $this->status = RoundStatus::from($stateData['status']);
    }


    public function export(): array {
        return [
            'deck' => array_column($this->deck->cards, 'value'),
            'bank' => [
                TokenType::Leather->value => array_column($this->bank->tokens[TokenType::Leather->value], 'value'),
                TokenType::Spice->value => array_column($this->bank->tokens[TokenType::Spice->value], 'value'),
                TokenType::Cloth->value => array_column($this->bank->tokens[TokenType::Cloth->value], 'value'),
                TokenType::Silver->value => array_column($this->bank->tokens[TokenType::Silver->value], 'value'),
                TokenType::Gold->value => array_column($this->bank->tokens[TokenType::Gold->value], 'value'),
                TokenType::Diamond->value => array_column($this->bank->tokens[TokenType::Diamond->value], 'value'),
                TokenType::Camel->value => array_column($this->bank->tokens[TokenType::Camel->value], 'value'),
                TokenType::Bonus_3->value => array_column($this->bank->tokens[TokenType::Bonus_3->value], 'value'),
                TokenType::Bonus_4->value => array_column($this->bank->tokens[TokenType::Bonus_4->value], 'value'),
                TokenType::Bonus_5->value => array_column($this->bank->tokens[TokenType::Bonus_5->value], 'value')
            ],
            'market' => array_column($this->market->cards, 'value'),
            'playerAreas' => [
                PlayerId::Player1->value => [
                    'hand' => array_column($this->playerAreas[PlayerId::Player1->value]->hand, 'value'),
                    'herd' => count($this->playerAreas[PlayerId::Player1->value]->herd),
                    'tokens' => array_map(fn(Token $token) => ['type' => $token->type->value, 'value' => $token->value], $this->playerAreas[PlayerId::Player1->value]->tokens)
                ],
                PlayerId::Player2->value => [
                    'hand' => array_column($this->playerAreas[PlayerId::Player2->value]->hand, 'value'),
                    'herd' => count($this->playerAreas[PlayerId::Player2->value]->herd),
                    'tokens' => array_map(fn(Token $token) => ['type' => $token->type->value, 'value' => $token->value], $this->playerAreas[PlayerId::Player2->value]->tokens)
                ],
            ],
            'turnPlayerId' => $this->turnPlayerId->value,
            'status' => $this->status->value
        ];
    }


    private function takeCardFromMarket(int $targetCardIndex, PlayerArea $playerArea): void {
        $cardTaken = $this->market->removeCard($targetCardIndex);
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


    // Check if all the cards exist in the pool
    private function checkCardValidity(array $cards, array $pool): bool {
        foreach ($cards as $card) {
            $key = array_search($card, $pool, true);

            if ($key === false) {
                return false;
            }

            unset($pool[$key]);
        }

        return true;
    }


    private function triggerRoundOverSequence() : RoundStatus {
        $playerArea1 = $this->playerAreas[PlayerId::Player1->value];
        $playerArea2 = $this->playerAreas[PlayerId::Player2->value];

        // The player area with the most camels in their herd receives the camel token
        match (count($playerArea1->herd) <=> count($playerArea2->herd)) {
            1 => $playerArea1->addToken($this->bank->takeToken(TokenType::Camel)),
            -1 => $playerArea2->addToken($this->bank->takeToken(TokenType::Camel)),
            0 => null
        };

        // In the case of a tie, the player with the most bonus tokens takes the seal. If the players are still tied, the
        // one with the most goods tokens takes the seal
        $player1Scores = [
            $playerArea1->score(),
            count(array_filter($playerArea1->tokens, fn($token) => $token->type->isBonus())),
            count(array_filter($playerArea1->tokens, fn($token) => $token->type->isGood()))
        ];

        $player2Scores = [
            $playerArea2->score(),
            count(array_filter($playerArea2->tokens, fn($token) => $token->type->isBonus())),
            count(array_filter($playerArea2->tokens, fn($token) => $token->type->isGood()))
        ];

        return match ($player1Scores <=> $player2Scores) {
            1 => RoundStatus::Player1Win,
            -1 => RoundStatus::Player2Win,
            0 => RoundStatus::Draw,
        };
    }


    // $targetCardIndices = the indices of the market cards that the user selected to take, $exchangeCards = the cards in
    // the user's hand/herd that they selected to exchange
    private function validateTakeAction(array $targetCardIndices, array $exchangeCards, PlayerId $playerId): ?RoundActionReturn {
        if ($this->status !== RoundStatus::InProgress) {
            return RoundActionReturn::StaleRequest;
        }

        if ($playerId !== $this->turnPlayerId) {
            return RoundActionReturn::TurnViolation;
        }

        $playerArea = $this->playerAreas[$this->turnPlayerId->value];
        $remainingHandCapacity = $this->handLimit->value - count($playerArea->hand);
        $camelCardsExchanged = count(array_keys($exchangeCards, Card::Camel, true));

        // If the array targetCardIndices holds duplicate/non-int/out of bounds/undefined indices or is empty or if the
        // exchangeCards array holds keys that the user doesn't have in their hand/herd
        if (empty($targetCardIndices) ||
            array_any(
                $targetCardIndices,
                fn ($targetCardIndex) => !is_int($targetCardIndex) || !isset($this->market->cards[$targetCardIndex])
            ) ||

            count($targetCardIndices) !== count(array_unique($targetCardIndices)) ||
            !$this->checkCardValidity($exchangeCards, [...$playerArea->hand, ...$playerArea->herd])
        ) {
            return RoundActionReturn::InvalidInput;
        }

        $targetCards = [];
        foreach ($targetCardIndices as $targetCardIndex) {
            $targetCards[] = $this->market->cards[$targetCardIndex];
        }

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

        if ($onlyCamels) {
            // If not all the available camel cards are selected
            if (count($targetCardIndices) !== count(array_keys($this->market->cards, Card::Camel, true))) {
                return RoundActionReturn::InvalidInput;
            }

            if (count($exchangeCards) !== 0) {
                return RoundActionReturn::ExchangeNotAllowed;
            }
        }

        else if ($onlyGoods) {
            if (count($targetCardIndices) === 1) {
                if (count($exchangeCards) !== 0) {
                    return RoundActionReturn::ExchangeNotAllowed;
                }

                if ($remainingHandCapacity === 0) {
                    return RoundActionReturn::HandLimitExceeded;
                }
            }

            else if (count($targetCardIndices) !== count($exchangeCards)) {
                return RoundActionReturn::ExchangeCountMismatch;
            }

            else if (array_any($targetCards, fn ($targetCard) => in_array($targetCard, $exchangeCards, true))) {
                return RoundActionReturn::SameGoodExchange;
            }

            // Exchanging with camel cards increases the hand size
            else if ($camelCardsExchanged > $remainingHandCapacity) {
                return RoundActionReturn::HandLimitExceeded;
            }
        }

        // If the target cards don't include only goods or camels
        else {
            return RoundActionReturn::InvalidInput;
        }

        // Null because the actual return value has not been determined yet
        return null;
    }

    public function executeTakeAction(array $targetCardIndices, array $exchangeCards, PlayerId $playerId): RoundActionReturn {
        // Re-index both arrays to assure they are 0-indexed
        $targetCardIndices = array_values($targetCardIndices);
        $exchangeCards = array_values($exchangeCards);

        $roundActionReturn = $this->validateTakeAction($targetCardIndices, $exchangeCards, $playerId);
        if ($roundActionReturn !== null) {
            return $roundActionReturn;
        }

        $playerArea = $this->playerAreas[$this->turnPlayerId->value];

        // Take all the camel cards
        if ($this->market->cards[$targetCardIndices[0]] === Card::Camel) {
            $camelIndices = array_keys($this->market->cards, Card::Camel, true);
            foreach ($camelIndices as $camelIndex) {
                $this->takeCardFromMarket($camelIndex, $playerArea);
            }

            if (!$this->refillMarket($camelIndices)) {
                $this->status = $this->triggerRoundOverSequence();
                return RoundActionReturn::SuccessRoundOver;
            }
        }

        // Take a single good
        else if (count($targetCardIndices) === 1) {
            $this->takeCardFromMarket($targetCardIndices[0], $playerArea);

            if (!$this->refillMarket($targetCardIndices)) {
                $this->status = $this->triggerRoundOverSequence();
                return RoundActionReturn::SuccessRoundOver;
            }
        }

        // Exchange several cards between the market and the player area
        else if (count($targetCardIndices) === count($exchangeCards)) {
            foreach ($targetCardIndices as $i => $targetCardIndex) {
                $cardExchanged = $playerArea->removeCard($exchangeCards[$i]);
                $cardTaken = $this->market->removeCard($targetCardIndex);

                $playerArea->addCard($cardTaken);
                $this->market->addCard($cardExchanged, $targetCardIndex);
            }
        }

        $this->turnPlayerId = $this->turnPlayerId->opponent();
        return RoundActionReturn::Success;
    }


    private function validateSaleAction(array $saleCards, PlayerId $playerId): ?RoundActionReturn {
        if ($this->status !== RoundStatus::InProgress) {
            return RoundActionReturn::StaleRequest;
        }

        if ($playerId !== $this->turnPlayerId) {
            return RoundActionReturn::TurnViolation;
        }

        $playerArea = $this->playerAreas[$this->turnPlayerId->value];

        // If the saleCards array holds cards that the user doesn't have in their hand/herd
        if (!$this->checkCardValidity($saleCards, [...$playerArea->hand, ...$playerArea->herd])) {
            return RoundActionReturn::InvalidInput;
        }

        if (empty($saleCards)) {
            return RoundActionReturn::InvalidInput;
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

        return null;
    }

    public function executeSaleAction(array $saleCards, PlayerId $playerId): RoundActionReturn {
        $saleCards = array_values($saleCards);

        $roundActionReturn = $this->validateSaleAction($saleCards, $playerId);
        if ($roundActionReturn !== null) {
            return $roundActionReturn;
        }

        $playerArea = $this->playerAreas[$this->turnPlayerId->value];

        $tokenType = TokenType::from($saleCards[0]->value);
        foreach ($saleCards as $saleCard) {
            $playerArea->removeCard($saleCard);
            $tokenRewarded = $this->bank->takeToken($tokenType);

            if ($tokenRewarded !== null) {
                $playerArea->addToken($tokenRewarded);
            }
        }

        $bonusTokenType = TokenType::bonusForSaleCount(count($saleCards));
        $bonusTokenRewarded = ($bonusTokenType !== null) ? $this->bank->takeToken($bonusTokenType) : null;

        if ($bonusTokenRewarded !== null) {
            $playerArea->addToken($bonusTokenRewarded);
        }

        if ($this->bank->countDepletedGoodsTokens() === 3) {
            $this->status = $this->triggerRoundOverSequence();
            return RoundActionReturn::SuccessRoundOver;
        }

        $this->turnPlayerId = $this->turnPlayerId->opponent();
        return RoundActionReturn::Success;
    }
}
