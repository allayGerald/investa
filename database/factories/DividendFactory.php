<?php

namespace Database\Factories;

use App\Enums\DividendType;
use App\Models\Dividend;
use App\Models\Ticker;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DividendFactory extends Factory
{
    protected $model = Dividend::class;

    public function definition(): array
    {
        $amountPerShare = $this->faker->randomFloat(2, 5, 50);
        $sharesHeld = $this->faker->numberBetween(100, 5000);
        $totalAmount = $amountPerShare * $sharesHeld;
        $taxWithheld = $totalAmount * 0.05;
        $netAmount = $totalAmount - $taxWithheld;
        $wap = $this->faker->randomFloat(2, 200, 1000);

        return [
            'user_id' => User::factory(),
            'ticker_id' => Ticker::factory(),
            'ex_dividend_date' => $this->faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'record_date' => null,
            'payment_date' => $this->faker->dateTimeBetween('now', '+3 months')->format('Y-m-d'),
            'amount_per_share' => $amountPerShare,
            'shares_held' => $sharesHeld,
            'total_amount' => round($totalAmount, 2),
            'dividend_type' => DividendType::REGULAR,
            'tax_withheld' => round($taxWithheld, 2),
            'net_amount' => round($netAmount, 2),
            'wap_at_ex_date' => $wap,
            'yield_on_cost_gross' => $wap > 0 ? round(($amountPerShare / $wap) * 100, 4) : 0,
            'yield_on_cost_net' => $wap > 0 ? round(($amountPerShare * 0.95 / $wap) * 100, 4) : 0,
            'notes' => null,
            'is_reinvested' => false,
            'reinvestment_transaction_id' => null,
        ];
    }

    public function regular(): static
    {
        return $this->state(fn (array $attributes) => [
            'dividend_type' => DividendType::REGULAR,
        ]);
    }

    public function special(): static
    {
        return $this->state(fn (array $attributes) => [
            'dividend_type' => DividendType::SPECIAL,
        ]);
    }

    public function reinvested(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_reinvested' => true,
        ]);
    }
}
