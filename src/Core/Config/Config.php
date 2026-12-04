<?php

declare(strict_types=1);

namespace Jaipur\Core\Config;

final readonly class Config {
    public function __construct(
        public bool $wildDeck = false, // Randomly populated deck
        public GameScale $gameScale = GameScale::Standard,
        public TokenPricing $tokenPricing = TokenPricing::Standard,
        public MarketSize $marketSize = MarketSize::Standard,
        public HandLimit $handLimit = HandLimit::Standard,
        public BestOf $bestOf = BestOf::Standard
    ) {}


    public static function fromArray(array $data): self {
        return new self(
            $data['wildDeck'],
            GameScale::from($data['gameScale']),
            TokenPricing::from($data['tokenPricing']),
            MarketSize::from($data['marketSize']),
            HandLimit::from($data['handLimit']),
            BestOf::from($data['bestOf'])
        );
    }
}
