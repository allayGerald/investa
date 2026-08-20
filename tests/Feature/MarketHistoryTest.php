<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Ticker $ticker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->ticker = Ticker::factory()->create(['symbol' => 'CRDB']);

        TickerDailyPrice::factory()->create([
            'ticker_id' => $this->ticker->id,
            'trading_date' => '2026-08-17',
            'closing_price' => 100,
            'volume' => 1000,
            'outstanding_bids' => 60,
            'outstanding_offers' => 40,
        ]);

        TickerDailyPrice::factory()->create([
            'ticker_id' => $this->ticker->id,
            'trading_date' => '2026-08-18',
            'closing_price' => 110,
            'volume' => 2000,
            'outstanding_bids' => 30,
            'outstanding_offers' => 70,
        ]);
    }

    public function test_history_api_returns_rows_with_derived_metrics(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson("/api/tickers/{$this->ticker->id}/history?from=2026-08-01&to=2026-08-31");

        $response->assertStatus(200);

        $history = $response->json('history');
        $this->assertCount(2, $history);

        // Second day derived metrics.
        $second = $history[1];
        $this->assertSame('2026-08-18', $second['trading_date']);
        $this->assertEquals(10.0, $second['price_change']);
        $this->assertEquals(10.0, $second['price_change_pct']);
        $this->assertEquals(1000, $second['volume_change']);
        $this->assertEquals(0.3, $second['bid_pressure']);
        $this->assertEquals(0.7, $second['offer_pressure']);
    }

    public function test_history_page_renders(): void
    {
        $response = $this->actingAs($this->user)
            ->get("/market?ticker={$this->ticker->id}&tab=history");

        $response->assertStatus(200);
    }

    public function test_history_requires_authentication(): void
    {
        $this->get("/api/tickers/{$this->ticker->id}/history")
            ->assertRedirect('/login');
    }
}
