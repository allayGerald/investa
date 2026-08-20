<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Ticker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $shares = $this->faker->numberBetween(100, 5000);
        $pricePerShare = $this->faker->randomFloat(2, 100, 3000);
        $grossAmount = $shares * $pricePerShare;
        $charges = $grossAmount * 0.035; // Approximate 3.5% charges
        $totalAmount = $grossAmount + $charges;

        return [
            'user_id' => User::factory(),
            'ticker_id' => Ticker::factory(),
            'transaction_type' => TransactionType::BUY, // Default to buy, can be overridden
            'transaction_date' => $this->faker->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'shares' => $shares,
            'price_per_share' => $pricePerShare,
            'total_charges' => round($charges, 2),
            'total_amount' => round($totalAmount, 2),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Create a sell transaction
     */
    public function sell(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'transaction_type' => TransactionType::SELL,
            ];
        });
    }

    public function buy(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'transaction_type' => TransactionType::BUY,
            ];
        });
    }

    public function split(int $ratioFrom = 1, int $ratioTo = 2): static
    {
        return $this->state(function (array $attributes) use ($ratioFrom, $ratioTo) {
            return [
                'transaction_type' => TransactionType::SPLIT,
                'price_per_share' => 0,
                'total_amount' => 0,
                'total_charges' => 0,
                'split_ratio_from' => $ratioFrom,
                'split_ratio_to' => $ratioTo,
            ];
        });
    }
}
