<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use App\Models\User;
use App\Services\MarketSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MarketSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private MarketSummaryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->service = app(MarketSummaryService::class);
        Cache::flush();
    }

    public function test_empty_database_returns_empty_summary(): void
    {
        $summary = $this->service->getSummary('1d');

        $this->assertEmpty($summary['gainers']);
        $this->assertEmpty($summary['losers']);
        $this->assertEmpty($summary['most_active']);
        $this->assertNull($summary['as_of']);
    }

    public function test_daily_gainers_and_losers_ranked_correctly(): void
    {
        $tickerA = Ticker::factory()->create(['symbol' => 'AAA']);
        $tickerB = Ticker::factory()->create(['symbol' => 'BBB']);
        $tickerC = Ticker::factory()->create(['symbol' => 'CCC']);

        // A: +10%, B: -5%, C: +20%
        TickerDailyPrice::factory()->create([
            'ticker_id' => $tickerA->id, 'trading_date' => '2026-09-05',
            'closing_price' => 110, 'previous_close' => 100, 'volume' => 5000,
        ]);
        TickerDailyPrice::factory()->create([
            'ticker_id' => $tickerB->id, 'trading_date' => '2026-09-05',
            'closing_price' => 95, 'previous_close' => 100, 'volume' => 8000,
        ]);
        TickerDailyPrice::factory()->create([
            'ticker_id' => $tickerC->id, 'trading_date' => '2026-09-05',
            'closing_price' => 120, 'previous_close' => 100, 'volume' => 3000,
        ]);

        $summary = $this->service->getSummary('1d');

        // Gainers: C (+20%) first, then A (+10%)
        $this->assertCount(2, $summary['gainers']);
        $this->assertSame('CCC', $summary['gainers'][0]['symbol']);
        $this->assertSame('AAA', $summary['gainers'][1]['symbol']);

        // Losers: only B (-5%)
        $this->assertCount(1, $summary['losers']);
        $this->assertSame('BBB', $summary['losers'][0]['symbol']);

        // Most active: B (8000), A (5000), C (3000)
        $this->assertSame('BBB', $summary['most_active'][0]['symbol']);
        $this->assertSame('AAA', $summary['most_active'][1]['symbol']);
        $this->assertSame('CCC', $summary['most_active'][2]['symbol']);
    }

    public function test_range_period_computes_change_from_start_to_end(): void
    {
        $ticker = Ticker::factory()->create(['symbol' => 'TST']);

        // Day 1 close=100, Day 5 close=130 → +30%
        TickerDailyPrice::factory()->create([
            'ticker_id' => $ticker->id, 'trading_date' => '2026-08-29',
            'closing_price' => 100, 'previous_close' => 95, 'volume' => 1000,
        ]);
        TickerDailyPrice::factory()->create([
            'ticker_id' => $ticker->id, 'trading_date' => '2026-09-05',
            'closing_price' => 130, 'previous_close' => 125, 'volume' => 2000,
        ]);

        $summary = $this->service->getSummary('1w');

        $this->assertCount(1, $summary['gainers']);
        $this->assertEquals(30.0, $summary['gainers'][0]['change_pct']);
        $this->assertEquals(3000, $summary['gainers'][0]['volume']); // sum of volumes
    }

    public function test_market_summary_page_renders(): void
    {
        $this->actingAs($this->user)
            ->get('/market')
            ->assertStatus(200);
    }

    public function test_market_summary_with_period_param(): void
    {
        $this->actingAs($this->user)
            ->get('/market?period=1m')
            ->assertStatus(200);
    }
}
