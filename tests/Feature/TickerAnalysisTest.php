<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use App\Models\User;
use App\Services\Analysis\TickerAnalysisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TickerAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private Ticker $ticker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ticker = Ticker::factory()->create(['symbol' => 'CRDB']);
    }

    /**
     * Build a rising series of daily rows; last row overridable for scenarios.
     *
     * @param  array<string, mixed>  $lastOverrides
     */
    private function seedSeries(int $days, array $lastOverrides = []): void
    {
        $date = Carbon::parse('2026-06-01');
        $price = 100.0;

        for ($i = 0; $i < $days; $i++) {
            // Skip weekends to mimic trading days (not required, but realistic).
            while ($date->isWeekend()) {
                $date->addDay();
            }

            $isLast = $i === $days - 1;
            $price += 1; // steady uptrend

            TickerDailyPrice::factory()->create(array_merge([
                'ticker_id' => $this->ticker->id,
                'trading_date' => $date->format('Y-m-d'),
                'opening_price' => $price - 1,
                'closing_price' => $price,
                'high' => $price + 1,
                'low' => $price - 2,
                'volume' => 1000,
                'normal_board_volume' => 1000,
                'block_trade_volume' => 0,
                'deals' => 20,
                'outstanding_bids' => 50,
                'outstanding_offers' => 50,
            ], $isLast ? $lastOverrides : []));

            $date->addDay();
        }
    }

    private function service(): TickerAnalysisService
    {
        return app(TickerAnalysisService::class);
    }

    public function test_returns_unavailable_without_history(): void
    {
        $result = $this->service()->analyze($this->ticker);

        $this->assertFalse($result['available']);
    }

    public function test_produces_separated_readouts_on_an_uptrend(): void
    {
        $this->seedSeries(30);

        $a = $this->service()->analyze($this->ticker);

        $this->assertTrue($a['available']);
        $this->assertSame('bullish', $a['trend']['state']);
        $this->assertSame('bullish', $a['long_term']['posture']);
        $this->assertArrayHasKey('timing', $a['short_term']);
        $this->assertTrue($a['relative_volume']['sufficient']);
    }

    public function test_confirmed_buyer_pressure_when_price_rises_on_volume(): void
    {
        $this->seedSeries(30, [
            'outstanding_bids' => 90,
            'outstanding_offers' => 10,
        ]);

        $a = $this->service()->analyze($this->ticker);

        $this->assertSame('buyer_heavy', $a['order_flow']['state']);
        $this->assertTrue($a['order_flow']['confirmed']);
    }

    public function test_bid_heavy_but_falling_price_is_unconfirmed(): void
    {
        // Last day closes below the previous day, despite a heavy bid queue.
        $this->seedSeries(30, [
            'closing_price' => 100, // well below the ~129 prior close
            'outstanding_bids' => 90,
            'outstanding_offers' => 10,
        ]);

        $a = $this->service()->analyze($this->ticker);

        $this->assertSame('buyer_heavy', $a['order_flow']['state']);
        $this->assertFalse($a['order_flow']['confirmed']);
    }

    public function test_insufficient_history_yields_no_trend_state(): void
    {
        $this->seedSeries(4);

        $a = $this->service()->analyze($this->ticker);

        $this->assertTrue($a['available']);
        $this->assertNull($a['trend']['state']);
        $this->assertSame('none', $a['trend']['confidence']);
    }

    public function test_analysis_page_renders(): void
    {
        $this->seedSeries(25);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get("/market?ticker={$this->ticker->id}&tab=analysis")
            ->assertStatus(200);
    }
}
