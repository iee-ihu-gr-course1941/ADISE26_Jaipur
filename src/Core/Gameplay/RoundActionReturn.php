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
}
