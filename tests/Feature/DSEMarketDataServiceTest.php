<?php

namespace Tests\Feature;

use App\Models\Ticker;
use App\Services\DSEMarketDataService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DSEMarketDataServiceTest extends TestCase
{
    use RefreshDatabase;

    private DSEMarketDataService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DSEMarketDataService();

        config([
            'services.dse.stock_market_data_url' => 'https://api.dse.co.tz/test',
            'services.dse.market_open_time' => '09:30',
            'services.dse.market_close_time' => '16:10',
            'app.timezone' => 'Africa/Dar_es_Salaam'
        ]);
    }

    public function test_fetches_and_updates_ticker_prices_successfully()
    {
        $ticker = Ticker::factory()->create([
            'symbol' => 'DCB',
            'current_price' => 100.0
        ]);

        $mockResponse = [
            [
                'company' => ['symbol' => 'DCB'],
                'openingPrice' => 155.0,
                'change' => 5.0,
                'high' => 165.0,
                'low' => 150.0,
                'volume' => 1000,
                'marketPrice' => 160.0,
                'bestBidPrice' => 158.0,
            ]
        ];

        Http::fake([
            'https://api.dse.co.tz/test' => Http::response($mockResponse, 200)
        ]);

        Carbon::setTestNow(Carbon::create(2024, 1, 15, 12, 0, 0, config('app.timezone')));

        $result = $this->service->fetchAndUpdatePrices();
;
        $this->assertEquals('success', $result['status']);
        $this->assertEquals(1, $result['updated_count']);

        $ticker->refresh();

        $this->assertEquals(160.0, $ticker->current_price); // openingPrice + change = 155 + 5 = 160
    }

    public function test_skips_update_on_weekends()
    {
        Carbon::setTestNow(Carbon::create(2024, 1, 13, 12, 0, 0, config('app.timezone'))); // Saturday

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('skipped', $result['status']);
        $this->assertEquals('not_trading_day', $result['reason']);
    }

    public function test_skips_update_outside_market_hours()
    {
        Carbon::setTestNow(Carbon::create(2024, 1, 15, 8, 0, 0, config('app.timezone'))); // Before market open

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('skipped', $result['status']);
        $this->assertEquals('outside_market_hours', $result['reason']);
    }

    public function test_skips_update_on_public_holidays()
    {
        Carbon::setTestNow(Carbon::create(2024, 1, 1, 12, 0, 0, config('app.timezone'))); // New Year's Day

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('skipped', $result['status']);
        $this->assertEquals('not_trading_day', $result['reason']);
    }

    public function test_calculates_current_price_with_fallbacks()
    {
        $ticker = Ticker::factory()->create([
            'symbol' => 'TEST',
            'current_price' => 50.0
        ]);

        // Test fallback to marketPrice when openingPrice + change fails
        $mockResponse = [
            [
                'company' => ['symbol' => 'TEST'],
                'openingPrice' => 0,
                'change' => null,
                'marketPrice' => 100.0,
                'bestBidPrice' => 95.0,
                'high' => 105.0,
                'low' => 90.0,
                'volume' => 500,
            ]
        ];

        Http::fake([
            'https://api.dse.co.tz/test' => Http::response($mockResponse, 200)
        ]);

        Carbon::setTestNow(Carbon::create(2024, 1, 15, 12, 0, 0, config('app.timezone')));

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('success', $result['status']);

        $ticker->refresh();
        $this->assertEquals(100.0, $ticker->current_price); // Falls back to marketPrice
    }

    public function test_handles_api_connection_failure()
    {
        Http::fake([
            'https://api.dse.co.tz/test' => Http::response(null, 500)
        ]);

        Carbon::setTestNow(Carbon::create(2024, 1, 15, 12, 0, 0, config('app.timezone')));

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('error', $result['status']);
        $this->assertEquals('request_failed', $result['reason']);
    }

    public function test_returns_market_status()
    {
        Carbon::setTestNow(Carbon::create(2024, 1, 15, 12, 0, 0, config('app.timezone')));

        $status = $this->service->getMarketStatus();

        $this->assertTrue($status['is_market_day']);
        $this->assertTrue($status['is_market_hours']);
        $this->assertEquals('09:30', $status['market_open']);
        $this->assertEquals('16:10', $status['market_close']);
        $this->assertEquals(config('app.timezone'), $status['timezone']);
    }

    public function test_updates_existing_ticker_price()
    {
        Carbon::setTestNow(Carbon::create(2024, 1, 15, 12, 0, 0, config('app.timezone')));

        $ticker = Ticker::factory()->create([
            'symbol' => 'DCB',
            'current_price' => 100.0
        ]);

        $mockResponse = [
            [
                'company' => ['symbol' => 'DCB'],
                'openingPrice' => 155.0,
                'change' => 5.0,
                'high' => 165.0,
                'low' => 150.0,
                'volume' => 1000,
            ]
        ];

        Http::fake([
            'https://api.dse.co.tz/test' => Http::response($mockResponse, 200)
        ]);

        $result = $this->service->fetchAndUpdatePrices();

        $this->assertEquals('success', $result['status']);
        $this->assertEquals(1, $result['updated_count']);

        $ticker->refresh();
        $this->assertEquals(160.0, $ticker->current_price); // Updated from 100.0 to 160.0
    }
}
