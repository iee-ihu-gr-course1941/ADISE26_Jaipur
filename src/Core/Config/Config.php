<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

final readonly class Config {
    public function __construct(
        public GameScale $gameScale = GameScale::Standard,
        public MarketSize $marketSize = MarketSize::Standard,
        public HandLimit $handLimit = HandLimit::Standard,
        public TokenPricing $tokenPricing = TokenPricing::Standard,
        public bool $wildDeck = false, // Randomly populated deck
        public BestOf $bestOf = BestOf::Standard
    ) {}


    public static function fromArray(array $data): self {
        return new self(
            GameScale::from($data['gameScale']),
            MarketSize::from($data['marketSize']),
            HandLimit::from($data['handLimit']),
            TokenPricing::from($data['tokenPricing']),
            $data['wildDeck'],
            BestOf::from($data['bestOf'])
        );
    }
}
