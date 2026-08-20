<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Dividend;
use App\Models\Ticker;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private Ticker $ticker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->ticker = Ticker::factory()->create([
            'symbol' => 'TEST',
            'company_name' => 'Test Company',
            'sector' => 'Technology',
            'current_price' => 1000.00
        ]);
    }

    public function test_user_can_view_stock_detail_for_owned_stock(): void
    {
        // Create transactions for the user
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 80000.00,
            'total_charges' => 1360.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->has('stock')
                ->where('stock.symbol', 'TEST')
                ->where('stock.company_name', 'Test Company')
                ->where('stock.position.total_shares', 100)
        );
    }

    public function test_user_cannot_view_stock_detail_for_unowned_stock(): void
    {
        // Create transaction for other user only
        Transaction::factory()->create([
            'user_id' => $this->otherUser->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertNotFound();
    }

    public function test_stock_detail_calculations_are_accurate(): void
    {
        // Create multiple buy transactions
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 80000.00 + 1360.00, // Including charges
            'total_charges' => 1360.00,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 50,
            'price_per_share' => 900.00,
            'total_amount' => 45000.00 + 765.00, // Including charges
            'total_charges' => 765.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.position.total_shares', 150)
                ->where('stock.position.cost_basis_remaining.raw', fn($value) => abs($value - 127125.00) < 0.01)
                ->where('stock.position.current_market_value.raw', fn($value) => abs($value - 150000.00) < 0.01)
                ->where('stock.performance.unrealized_profit_loss.raw', fn($value) => abs($value - 22875.00) < 0.01)
                ->where('stock.transaction_summary.total_transactions', 2)
                ->where('stock.transaction_summary.buy_transactions', 2)
                ->where('stock.transaction_summary.sell_transactions', 0)
        );
    }

    public function test_stock_detail_with_sell_transactions(): void
    {
        // Buy 100 shares
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 81360.00, // Including charges
            'total_charges' => 1360.00,
        ]);

        // Sell 30 shares
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'shares' => 30,
            'price_per_share' => 950.00,
            'total_amount' => 28500.00 - 484.50, // Proceeds minus charges
            'total_charges' => 484.50,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.position.total_shares', 70) // 100 - 30
                ->where('stock.transaction_summary.total_transactions', 2)
                ->where('stock.transaction_summary.buy_transactions', 1)
                ->where('stock.transaction_summary.sell_transactions', 1)
                ->where('stock.total_shares_sold', 30)
        );
    }

    public function test_stock_transactions_endpoint_returns_paginated_data(): void
    {
        // Create transaction for the user
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}/transactions");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Stocks/Transactions')
            ->has('transactions')
            ->has('pagination')
            ->has('stock_info', fn ($stockInfo) => $stockInfo
                ->has('symbol')
                ->has('company_name')
                ->has('sector')
            )
            ->has('ticker_id')
        );
    }

    public function test_user_cannot_access_other_users_stock_transactions(): void
    {
        // Create transaction for other user
        Transaction::factory()->create([
            'user_id' => $this->otherUser->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/stocks/{$this->ticker->id}/transactions");

        $response->assertNotFound();
    }

    public function test_stock_detail_performance_metrics(): void
    {
        // Create profitable position
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'shares' => 100,
            'price_per_share' => 500.00, // Bought at 500, current price is 1000
            'total_amount' => 50850.00, // Including charges
            'total_charges' => 850.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.performance.is_profitable', true)
                ->where('stock.performance.unrealized_profit_loss.raw', fn($value) => abs($value - 49150.00) < 0.01)
                ->where('stock.performance.price_vs_average_cost.raw', fn($value) => abs($value - 500.0) < 0.01)
        );
    }

    public function test_guest_cannot_access_stock_details(): void
    {
        $response = $this->get("/stocks/{$this->ticker->id}");
        $response->assertRedirect('/login');
    }

    public function test_nonexistent_stock_returns_404(): void
    {
        $response = $this->actingAs($this->user)
            ->get('/stocks/99999');

        $response->assertNotFound();
    }

    public function test_average_days_held_calculation(): void
    {
        // Create transactions with different dates and amounts
        $baseDate = now()->subDays(100);
        
        // First transaction: 100 days ago, $50,000 investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => $baseDate,
            'shares' => 100,
            'price_per_share' => 500.00,
            'total_amount' => 50000.00,
            'total_charges' => 850.00,
        ]);

        // Second transaction: 10 days ago, $10,000 investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(10),
            'shares' => 20,
            'price_per_share' => 500.00,
            'total_amount' => 10000.00,
            'total_charges' => 170.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        
        // Expected weighted average: (50000*100 + 10000*10) / (50000+10000) = ~83 days (allow some variance)
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.time_metrics.average_days_held', fn($value) => $value >= 80 && $value <= 90)
        );
    }

    public function test_average_days_held_with_single_transaction(): void
    {
        // Single transaction 50 days ago
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(50),
            'shares' => 100,
            'price_per_share' => 500.00,
            'total_amount' => 50000.00,
            'total_charges' => 850.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.time_metrics.average_days_held', fn($value) => $value >= 48 && $value <= 52)
        );
    }

    public function test_average_days_held_excludes_sell_transactions(): void
    {
        // Buy transaction 100 days ago
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(100),
            'shares' => 100,
            'price_per_share' => 500.00,
            'total_amount' => 50000.00,
            'total_charges' => 850.00,
        ]);

        // Sell transaction 50 days ago (should not affect average days held)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => now()->subDays(50),
            'shares' => 30,
            'price_per_share' => 600.00,
            'total_amount' => 18000.00 - 306.00, // Proceeds minus charges
            'total_charges' => 306.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();
        // Should still show ~100 days (only buy transactions count)
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.time_metrics.average_days_held', fn($value) => $value >= 98 && $value <= 102)
        );
    }

    public function test_fifo_cost_basis_with_multiple_lots_and_partial_sell(): void
    {
        // Buy 100 shares @ 500 (cheap lot) - total with charges = 50,850
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(60),
            'shares' => 100,
            'price_per_share' => 500.00,
            'total_amount' => 50850.00, // Including charges
            'total_charges' => 850.00,
        ]);

        // Buy 50 shares @ 900 (expensive lot) - total with charges = 46,350
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(30),
            'shares' => 50,
            'price_per_share' => 900.00,
            'total_amount' => 46350.00, // Including charges
            'total_charges' => 1350.00,
        ]);

        // Sell 100 shares (should consume all of Lot 1 under FIFO)
        // Sell proceeds net of charges = 78,000
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => now()->subDays(10),
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 78000.00, // Net proceeds after charges
            'total_charges' => 2000.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();

        // FIFO: Lot 1 (100 @ 508.50 cost/share) fully consumed by sell
        // Remaining: Lot 2 = 50 shares at 927.00 cost/share
        // Cost basis remaining = 50 * 927.00 = 46,350
        // Current market value = 50 * 1000 = 50,000
        // Unrealized P/L = 50,000 - 46,350 = 3,650
        // Realized P/L = 78,000 - 50,850 = 27,150
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.position.total_shares', 50)
                ->where('stock.position.cost_basis_remaining.raw', fn($value) => abs($value - 46350.00) < 0.01)
                ->where('stock.position.current_market_value.raw', fn($value) => abs($value - 50000.00) < 0.01)
                ->where('stock.performance.unrealized_profit_loss.raw', fn($value) => abs($value - 3650.00) < 0.01)
                ->has('stock.realized_trading')
                ->where('stock.realized_trading.realized_profit_loss.raw', fn($value) => abs($value - 27150.00) < 0.01)
                ->where('stock.realized_trading.total_shares_sold', 100)
        );
    }

    public function test_total_return_includes_dividends(): void
    {
        // Buy 100 shares
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(90),
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 81360.00, // Including charges
            'total_charges' => 1360.00,
        ]);

        // Receive dividends (all-time net = 5,000)
        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subDays(60),
            'amount_per_share' => 30.00,
            'shares_held' => 100,
            'total_amount' => 3000.00,
            'net_amount' => 2700.00,
            'tax_withheld' => 300.00,
        ]);

        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subDays(30),
            'amount_per_share' => 25.00,
            'shares_held' => 100,
            'total_amount' => 2500.00,
            'net_amount' => 2300.00,
            'tax_withheld' => 200.00,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();

        // Unrealized P/L = (100 * 1000) - 81,360 = 18,640
        // Realized P/L = 0 (no sells)
        // Net dividends = 2,700 + 2,300 = 5,000
        // Total Return = 18,640 + 0 + 5,000 = 23,640
        // Total Return % = 23,640 / 81,360 = 29.06%
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.total_return.amount.raw', fn($value) => abs($value - 23640.00) < 0.01)
                ->where('stock.total_return.percentage.raw', fn($value) => abs($value - 29.06) < 0.1)
                ->where('stock.total_return.is_profitable', true)
                ->where('stock.dividend_income.payment_count', 2)
                ->where('stock.dividend_income.total_dividends_net.raw', fn($value) => abs($value - 5000.00) < 0.01)
        );
    }

    public function test_total_return_with_sells_and_dividends(): void
    {
        // Buy 100 shares @ 800 (total with charges = 81,360)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => now()->subDays(90),
            'shares' => 100,
            'price_per_share' => 800.00,
            'total_amount' => 81360.00,
            'total_charges' => 1360.00,
        ]);

        // Sell 30 shares (net proceeds = 28,015.50)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => now()->subDays(50),
            'shares' => 30,
            'price_per_share' => 950.00,
            'total_amount' => 28015.50, // net of charges
            'total_charges' => 484.50,
        ]);

        // Dividend (net = 3,500)
        Dividend::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'ex_dividend_date' => now()->subDays(30),
            'amount_per_share' => 50.00,
            'shares_held' => 70,
            'total_amount' => 3500.00,
            'net_amount' => 3500.00,
            'tax_withheld' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/stocks/{$this->ticker->id}");

        $response->assertOk();

        // FIFO: single lot, cost/share = 81,360/100 = 813.60
        // Remaining: 70 shares, cost basis = 70 * 813.60 = 56,952
        // Unrealized P/L = (70 * 1000) - 56,952 = 13,048
        // Realized P/L = 28,015.50 - (30 * 813.60) = 28,015.50 - 24,408 = 3,607.50
        // Total Return = 13,048 + 3,607.50 + 3,500 = 20,155.50
        // Total Return % = 20,155.50 / 81,360 = 24.77%
        $response->assertInertia(fn ($page) => 
            $page->component('Stocks/Show')
                ->where('stock.position.total_shares', 70)
                ->where('stock.total_return.amount.raw', fn($value) => abs($value - 20155.50) < 1.0)
                ->where('stock.total_return.is_profitable', true)
                ->where('stock.realized_trading.realized_profit_loss.raw', fn($value) => abs($value - 3607.50) < 1.0)
                ->where('stock.dividend_income.total_dividends_net.raw', fn($value) => abs($value - 3500.00) < 0.01)
        );
    }
}
