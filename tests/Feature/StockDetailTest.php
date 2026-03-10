<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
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
}
