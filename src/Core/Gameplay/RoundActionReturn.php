<?php

declare(strict_types=1);

namespace Jaipur\Core\Gameplay;

// Return types for the takeAction/sellAction functions. The non-success returns indicate a wrong input by the user
enum RoundActionReturn {
    case TurnViolation;
    case InvalidInput;
    case ExchangeNotAllowed;
    case ExchangeCountMismatch;
    case SameGoodExchange;
    case HandLimitExceeded;
    case MixedMarketSelection;
    case MultipleGoodsSale;
    case CamelSaleNotAllowed;
    case InvalidSaleQuantity;
    case SuccessRoundOver;
    case Success;


    public function message(): string {
        return match ($this) {
            self::ExchangeNotAllowed => 'To take camels or a single card, do not select any of your own cards',
            self::ExchangeCountMismatch => 'You must exchange the same number of cards',
            self::SameGoodExchange => 'The same goods type cannot be both taken from and returned to the market',
            self::HandLimitExceeded => 'You have exceeded the hand limit',
            self::MixedMarketSelection => 'You can either take goods or camels, not both',
            self::MultipleGoodsSale => 'Only one type of good can be sold at a time',
            self::CamelSaleNotAllowed => 'Camels cannot be sold',
            self::InvalidSaleQuantity => 'A sale of silver, gold or diamonds must include a minimum of 2 cards',
            default => 'That move is not allowed'
        };
    }
}
