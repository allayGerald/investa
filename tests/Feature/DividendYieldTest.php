<?php

namespace Tests\Feature;

use App\Enums\DividendType;
use App\Enums\TransactionType;
use App\Models\Dividend;
use App\Models\Ticker;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DividendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DividendYieldTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Ticker $ticker;
    private DividendService $dividendService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->ticker = Ticker::factory()->create([
            'symbol' => 'CRDB',
            'company_name' => 'CRDB Bank',
            'sector' => 'Banking',
            'current_price' => 500.00
        ]);
        $this->dividendService = app(DividendService::class);
    }

    public function test_wap_calculation_with_single_buy(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
        ]);

        $result = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-06-01'
        );

        $this->assertEquals(1000, $result['eligible_shares']);
        $this->assertEquals(400.00, $result['wap']);
        $this->assertEquals(400000.00, $result['total_cost_basis']);
    }

    public function test_wap_calculation_with_multiple_buys(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 500,
            'price_per_share' => 400.00,
            'total_amount' => 200000.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-02-15',
            'shares' => 500,
            'price_per_share' => 600.00,
            'total_amount' => 300000.00,
        ]);

        $result = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-06-01'
        );

        $this->assertEquals(1000, $result['eligible_shares']);
        $this->assertEquals(500.00, $result['wap']);
        $this->assertEquals(500000.00, $result['total_cost_basis']);
    }

    public function test_wap_calculation_with_fifo_sell(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 500,
            'price_per_share' => 400.00,
            'total_amount' => 200000.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-02-15',
            'shares' => 500,
            'price_per_share' => 600.00,
            'total_amount' => 300000.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-03-15',
            'shares' => 300,
            'price_per_share' => 550.00,
            'total_amount' => 165000.00,
        ]);

        $result = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-06-01'
        );

        // FIFO: 300 sold from first batch (400), remaining 200@400 + 500@600
        // WAP = (200*400 + 500*600) / 700 = (80000 + 300000) / 700 = 542.857...
        $this->assertEquals(700, $result['eligible_shares']);
        $this->assertEqualsWithDelta(542.86, $result['wap'], 1.0);
    }

    public function test_wap_calculation_respects_date(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 500,
            'price_per_share' => 400.00,
            'total_amount' => 200000.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-06-15',
            'shares' => 500,
            'price_per_share' => 600.00,
            'total_amount' => 300000.00,
        ]);

        $resultBefore = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-03-01'
        );

        $resultAfter = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-09-01'
        );

        $this->assertEquals(500, $resultBefore['eligible_shares']);
        $this->assertEquals(400.00, $resultBefore['wap']);

        $this->assertEquals(1000, $resultAfter['eligible_shares']);
        $this->assertEquals(500.00, $resultAfter['wap']);
    }

    public function test_wap_returns_zero_for_no_holdings(): void
    {
        $result = $this->dividendService->calculateWapAtDate(
            $this->user->id,
            $this->ticker->id,
            '2024-06-01'
        );

        $this->assertEquals(0, $result['eligible_shares']);
        $this->assertEquals(0, $result['wap']);
    }

    public function test_create_dividend_calculates_yield_on_cost(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
        ]);

        $dividend = $this->dividendService->createDividend($this->user, [
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => '2024-06-01',
            'amount_per_share' => 20.00,
            'dividend_type' => 'regular',
        ]);

        $this->assertEquals(400.00, $dividend->wap_at_ex_date);
        $this->assertEquals(1000, $dividend->shares_held);
        $this->assertEquals(20000.00, $dividend->total_amount);
        
        // Yield on cost gross = (20 / 400) * 100 = 5%
        $this->assertEqualsWithDelta(5.0, $dividend->yield_on_cost_gross, 0.01);
        
        // Yield on cost net = (20 * 0.95 / 400) * 100 = 4.75%
        $this->assertEqualsWithDelta(4.75, $dividend->yield_on_cost_net, 0.01);
    }

    public function test_create_dividend_fails_without_holdings(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No shares held on ex-dividend date');

        $this->dividendService->createDividend($this->user, [
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => '2024-06-01',
            'amount_per_share' => 20.00,
        ]);
    }

    public function test_ticker_dividend_metrics_with_no_history(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 1000,
        ]);

        $metrics = $this->dividendService->getTickerDividendMetrics($this->user, $this->ticker->id);

        $this->assertFalse($metrics['has_dividend_history']);
        $this->assertEquals(0, $metrics['ttm_payment_count']);
        $this->assertEquals(0, $metrics['ttm_dividends_per_share']);
    }

    public function test_ticker_dividend_metrics_with_history(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
        ]);

        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subMonths(6),
            'amount_per_share' => 15.00,
            'shares_held' => 1000,
            'total_amount' => 15000.00,
            'net_amount' => 14250.00,
            'yield_on_cost_gross' => 3.75,
            'yield_on_cost_net' => 3.5625,
        ]);

        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subMonths(3),
            'amount_per_share' => 20.00,
            'shares_held' => 1000,
            'total_amount' => 20000.00,
            'net_amount' => 19000.00,
            'yield_on_cost_gross' => 5.0,
            'yield_on_cost_net' => 4.75,
        ]);

        $metrics = $this->dividendService->getTickerDividendMetrics($this->user, $this->ticker->id);

        $this->assertTrue($metrics['has_dividend_history']);
        $this->assertEquals(2, $metrics['ttm_payment_count']);
        $this->assertEquals(35.00, $metrics['ttm_dividends_per_share']);
        $this->assertEquals(35000.00, $metrics['ttm_total_dividends_gross']);
        
        // Current yield = (35 / 500) * 100 = 7%
        $this->assertEqualsWithDelta(7.0, $metrics['current_yield_gross'], 0.01);
    }

    public function test_stock_detail_includes_dividend_metrics(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
            'total_charges' => 6800.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->has('dividendMetrics')
                ->where('dividendMetrics.has_dividend_history', false)
                ->has('recentDividends')
        );
    }

    public function test_stock_detail_shows_dividend_history(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
            'total_charges' => 6800.00,
        ]);

        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subMonths(1),
            'amount_per_share' => 20.00,
            'shares_held' => 1000,
            'total_amount' => 20000.00,
            'wap_at_ex_date' => 400.00,
            'yield_on_cost_gross' => 5.0,
            'yield_on_cost_net' => 4.75,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('dividendMetrics.has_dividend_history', true)
                ->where('dividendMetrics.ttm_payment_count', 1)
                ->has('recentDividends', 1)
        );
    }

    public function test_update_dividend_recalculates_yield(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-15',
            'shares' => 1000,
            'price_per_share' => 400.00,
            'total_amount' => 400000.00,
        ]);

        $dividend = Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => '2024-06-01',
            'amount_per_share' => 20.00,
            'shares_held' => 1000,
            'total_amount' => 20000.00,
            'wap_at_ex_date' => 400.00,
            'yield_on_cost_gross' => 5.0,
            'yield_on_cost_net' => 4.75,
        ]);

        $updated = $this->dividendService->updateDividend($dividend, [
            'amount_per_share' => 40.00,
            'total_amount' => 40000.00,
        ]);

        // Yield on cost gross = (40 / 400) * 100 = 10%
        $this->assertEqualsWithDelta(10.0, $updated->yield_on_cost_gross, 0.01);
        $this->assertEqualsWithDelta(9.5, $updated->yield_on_cost_net, 0.01);
    }

    public function test_dividend_isolation_between_users(): void
    {
        $otherUser = User::factory()->create();

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 1000,
            'price_per_share' => 400.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 500,
            'price_per_share' => 300.00,
        ]);

        Dividend::factory()->create([
            'user_id' => $otherUser->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subMonths(1),
            'amount_per_share' => 25.00,
            'shares_held' => 500,
            'total_amount' => 12500.00,
        ]);

        $metrics = $this->dividendService->getTickerDividendMetrics($this->user, $this->ticker->id);

        $this->assertFalse($metrics['has_dividend_history']);
        $this->assertEquals(0, $metrics['ttm_payment_count']);
    }
}
