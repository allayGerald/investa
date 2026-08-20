<?php

namespace Tests\Unit\Analysis;

use App\Services\Analysis\OrderFlow;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    private OrderFlow $orderFlow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderFlow = new OrderFlow();
    }

    public function test_bid_heavy_with_rising_price_and_volume_is_confirmed(): void
    {
        $result = $this->orderFlow->compute(bids: 65, offers: 35, priceChangePct: 2.0, normalVolume: 1000);

        $this->assertSame('buyer_heavy', $result['state']);
        $this->assertTrue($result['confirmed']);
    }

    public function test_bid_heavy_with_falling_price_is_not_bullish(): void
    {
        // The exact case the user called out: bids >> offers but price falls.
        $result = $this->orderFlow->compute(bids: 80, offers: 20, priceChangePct: -1.5, normalVolume: 1000);

        $this->assertSame('buyer_heavy', $result['state']);
        $this->assertFalse($result['confirmed']);
        $this->assertStringContainsString('unconfirmed', $result['detail']);
    }

    public function test_pressure_is_unconfirmed_without_executed_volume(): void
    {
        $result = $this->orderFlow->compute(bids: 70, offers: 30, priceChangePct: 3.0, normalVolume: 0);

        $this->assertSame('buyer_heavy', $result['state']);
        $this->assertFalse($result['confirmed']);
    }

    public function test_balanced_book(): void
    {
        $result = $this->orderFlow->compute(bids: 50, offers: 50, priceChangePct: 0.0, normalVolume: 100);

        $this->assertSame('balanced', $result['state']);
    }

    public function test_no_orders_returns_null_state(): void
    {
        $result = $this->orderFlow->compute(bids: 0, offers: 0, priceChangePct: 1.0, normalVolume: 100);

        $this->assertNull($result['state']);
    }
}
