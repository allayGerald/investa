<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use App\Models\TickerDailySignal;
use App\Services\Analysis\DailySignalBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailySignalBuilderTest extends TestCase
{
    use RefreshDatabase;

    private Ticker $ticker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ticker = Ticker::factory()->create(['symbol' => 'CRDB']);
    }

    private function seedRows(int $days): void
    {
        $date = Carbon::parse('2026-06-01');
        $price = 100.0;

        for ($i = 0; $i < $days; $i++) {
            $price += 1;
            TickerDailyPrice::factory()->create([
                'ticker_id' => $this->ticker->id,
                'trading_date' => $date->format('Y-m-d'),
                'closing_price' => $price,
                'high' => $price + 1,
                'low' => $price - 2,
                'volume' => 1000,
                'normal_board_volume' => 1000,
                'block_trade_volume' => 0,
                'deals' => 20,
                'outstanding_bids' => 50,
                'outstanding_offers' => 50,
            ]);
            $date->addDay();
        }
    }

    public function test_builds_a_signal_row_per_trading_day(): void
    {
        $this->seedRows(25);

        $count = app(DailySignalBuilder::class)->build($this->ticker);

        $this->assertSame(25, $count);
        $this->assertSame(25, TickerDailySignal::where('ticker_id', $this->ticker->id)->count());
    }

    public function test_persists_condition_tags_and_states(): void
    {
        $this->seedRows(25);

        app(DailySignalBuilder::class)->build($this->ticker);

        $latest = TickerDailySignal::where('ticker_id', $this->ticker->id)
            ->orderByDesc('trading_date')
            ->first();

        $this->assertSame('bullish', $latest->trend_state);
        $this->assertContains('uptrend', $latest->condition_tags);
        $this->assertNotNull($latest->ma_short);
    }

    public function test_backfills_forward_returns(): void
    {
        $this->seedRows(25);

        app(DailySignalBuilder::class)->build($this->ticker);

        // The earliest row has 20+ future days, so all horizons are filled.
        $earliest = TickerDailySignal::where('ticker_id', $this->ticker->id)
            ->orderBy('trading_date')
            ->first();

        $this->assertNotNull($earliest->fwd_return_1d);
        $this->assertNotNull($earliest->fwd_return_5d);
        $this->assertNotNull($earliest->fwd_return_20d);
        $this->assertGreaterThan(0, (float) $earliest->fwd_return_1d);

        // The most recent row has no future yet.
        $latest = TickerDailySignal::where('ticker_id', $this->ticker->id)
            ->orderByDesc('trading_date')
            ->first();

        $this->assertNull($latest->fwd_return_1d);
    }

    public function test_is_idempotent(): void
    {
        $this->seedRows(15);

        $builder = app(DailySignalBuilder::class);
        $builder->build($this->ticker);
        $builder->build($this->ticker);

        $this->assertSame(15, TickerDailySignal::where('ticker_id', $this->ticker->id)->count());
    }
}
