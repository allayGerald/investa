<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use App\Services\Dse\DseMarketDataImporter;
use App\Services\Dse\PdfTextExtractor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DseMarketDataImporterTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://dse.co.tz/get/daily/report/token';

    private function fakeReport(): string
    {
        $block = 'On the Block Trade Pre-arranged Market board, CRDB counter traded a block of 10,000 shares.';

        // Column order matches the extractor's DOM reading order:
        // open, close, high, low, turnover, deals, volume, marketCap, bids, offers.
        return <<<TXT
        {$block}

        CRDB 2,690 2,680 2,710 2,660 948,656,030 1,373 353,959 6,999.73 125,541 167,673
        XYZ 100 100 100 100 0 0 0 1.00 0 0
        TXT;
    }

    private function importer(): DseMarketDataImporter
    {
        $this->app->instance(PdfTextExtractor::class, new class($this->fakeReport()) implements PdfTextExtractor {
            public function __construct(private string $text) {}

            public function extract(string $bytes): string
            {
                return $this->text;
            }
        });

        return $this->app->make(DseMarketDataImporter::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            self::URL => Http::response('%PDF-1.4 fake bytes', 200, ['Content-Type' => 'application/pdf']),
        ]);
    }

    public function test_imports_known_ticker_and_reports_unknown(): void
    {
        $crdb = Ticker::factory()->create(['symbol' => 'CRDB']);

        $result = $this->importer()->import(Carbon::parse('2026-08-18'), self::URL);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(['XYZ'], $result['unknown_tickers']);

        $this->assertDatabaseHas('ticker_daily_prices', [
            'ticker_id' => $crdb->id,
            'trading_date' => '2026-08-18',
            'closing_price' => 2680.00,
            'volume' => 353959,
            'normal_board_volume' => 343959, // 353,959 total - 10,000 block
            'outstanding_bids' => 125541,
            'outstanding_offers' => 167673,
            'block_trade_volume' => 10000,
        ]);

        $record = TickerDailyPrice::first();
        $this->assertEquals(6_999_730_000_000.0, (float) $record->market_cap);
    }

    public function test_updates_current_price_from_closing_when_requested(): void
    {
        $crdb = Ticker::factory()->create(['symbol' => 'CRDB', 'current_price' => 100.0]);

        $result = $this->importer()->import(Carbon::parse('2026-08-18'), self::URL, updateCurrentPrice: true);

        $this->assertSame(1, $result['current_prices_updated']);
        $this->assertEquals(2680.00, (float) $crdb->fresh()->current_price);
    }

    public function test_does_not_update_current_price_by_default(): void
    {
        $crdb = Ticker::factory()->create(['symbol' => 'CRDB', 'current_price' => 100.0]);

        $result = $this->importer()->import(Carbon::parse('2026-08-18'), self::URL);

        $this->assertSame(0, $result['current_prices_updated']);
        $this->assertEquals(100.00, (float) $crdb->fresh()->current_price);
    }

    public function test_import_is_idempotent(): void
    {
        Ticker::factory()->create(['symbol' => 'CRDB']);

        $this->importer()->import(Carbon::parse('2026-08-18'), self::URL);
        $second = $this->importer()->import(Carbon::parse('2026-08-18'), self::URL);

        $this->assertSame(0, $second['imported']);
        $this->assertSame(1, $second['updated']);
        $this->assertSame(1, TickerDailyPrice::count());
    }
}
