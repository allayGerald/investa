<?php

namespace Database\Factories;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TickerDailyPrice>
 */
class TickerDailyPriceFactory extends Factory
{
    protected $model = TickerDailyPrice::class;

    public function definition(): array
    {
        $open = $this->faker->randomFloat(2, 100, 5000);
        $close = round($open * $this->faker->randomFloat(4, 0.95, 1.05), 2);
        $high = max($open, $close) + $this->faker->randomFloat(2, 0, 50);
        $low = min($open, $close) - $this->faker->randomFloat(2, 0, 50);
        $volume = $this->faker->numberBetween(0, 500000);
        $blockTradeVolume = $this->faker->numberBetween(0, min(10000, $volume));

        return [
            'ticker_id' => Ticker::factory(),
            'trading_date' => $this->faker->unique()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'opening_price' => $open,
            'previous_close' => $open,
            'closing_price' => $close,
            'high' => round($high, 2),
            'low' => round(max($low, 0), 2),
            'turnover' => round($close * $volume, 2),
            'market_cap' => $this->faker->randomFloat(2, 1_000_000, 1_000_000_000_000),
            'deals' => $this->faker->numberBetween(0, 500),
            'volume' => $volume,
            'normal_board_volume' => $volume - $blockTradeVolume,
            'block_trade_volume' => $blockTradeVolume,
            'outstanding_bids' => $this->faker->numberBetween(0, 100000),
            'outstanding_offers' => $this->faker->numberBetween(0, 100000),
        ];
    }
}
