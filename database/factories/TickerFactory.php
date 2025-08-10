<?php

namespace Database\Factories;

use App\Models\Ticker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticker>
 */
class TickerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Ticker::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'symbol' => strtoupper($this->faker->unique()->lexify('????')),
            'company_name' => $this->faker->company . ' PLC',
            'sector' => $this->faker->randomElement(['Banking', 'Manufacturing', 'Telecommunications', 'Agriculture', 'Mining']),
            'current_price' => $this->faker->randomFloat(2, 100, 5000),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
