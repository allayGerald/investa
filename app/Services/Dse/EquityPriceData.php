<?php

namespace App\Services\Dse;

use Carbon\CarbonInterface;

/**
 * Immutable value object representing a single equity row extracted from a DSE
 * daily report. Holds raw observed values only - no derived metrics.
 */
final class EquityPriceData
{
    public function __construct(
        public readonly string $symbol,
        public readonly CarbonInterface $tradingDate,
        public readonly ?float $openingPrice = null,
        public readonly ?float $closingPrice = null,
        public readonly ?float $high = null,
        public readonly ?float $low = null,
        public readonly ?float $turnover = null,
        public readonly ?int $deals = null,
        public readonly ?int $volume = null,
        public readonly ?int $blockTradeVolume = null,
        public readonly ?float $marketCap = null,
        public readonly ?int $outstandingBids = null,
        public readonly ?int $outstandingOffers = null,
    ) {}

    /**
     * Normal (open) board volume, i.e. total reported volume excluding
     * pre-arranged block trades. Floored at zero to guard against reporting
     * inconsistencies. Null when total volume is unknown.
     */
    public function normalBoardVolume(): ?int
    {
        if ($this->volume === null) {
            return null;
        }

        return max(0, $this->volume - ($this->blockTradeVolume ?? 0));
    }

    /**
     * Map to the attribute array used to persist a TickerDailyPrice row.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'trading_date' => $this->tradingDate->format('Y-m-d'),
            'opening_price' => $this->openingPrice,
            'closing_price' => $this->closingPrice,
            'high' => $this->high,
            'low' => $this->low,
            'turnover' => $this->turnover,
            'deals' => $this->deals,
            'volume' => $this->volume,
            'normal_board_volume' => $this->normalBoardVolume(),
            'block_trade_volume' => $this->blockTradeVolume,
            'market_cap' => $this->marketCap,
            'outstanding_bids' => $this->outstandingBids,
            'outstanding_offers' => $this->outstandingOffers,
        ];
    }
}
