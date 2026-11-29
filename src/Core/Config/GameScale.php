<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

use Jaipur\Core\Zones\Bank;
use Jaipur\Core\Zones\Deck;

/**
 * Change deck size
 * @see Deck::loadNonRandomCardCopies() to better understand the values
 * @see Bank::$tokens get scaled appropriately
 */
enum GameScale: int {
    case Reduced = 42;
    case Standard = 55;
    case Extended = 68;
}
