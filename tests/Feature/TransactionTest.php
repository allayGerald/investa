<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\Ticker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
        ]);
        
        // Create test tickers
        $this->ticker = Ticker::factory()->create([
            'symbol' => 'CRDB',
            'company_name' => 'CRDB Bank PLC',
            'sector' => 'Banking',
            'current_price' => 350.00,
        ]);
    }

    public function test_can_view_transactions_index()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->count(3)
            ->create();

        $response = $this->actingAs($user)->get('/transactions');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 3)
        );
    }

    public function test_can_paginate_transactions()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        // Create 12 transactions (more than the 5 per page limit when explicitly set)
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->count(12)
            ->create();

        // Test first page with explicit per_page=5
        $response = $this->actingAs($user)->get('/transactions?per_page=5');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 5)
                ->has('pagination')
                ->where('pagination.current_page', 1)
                ->where('pagination.last_page', 3)
                ->where('pagination.per_page', 5)
                ->where('pagination.total', 12)
                ->where('pagination.has_more_pages', true)
        );

        // Test second page
        $response = $this->actingAs($user)->get('/transactions?page=2&per_page=5');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 5)
                ->where('pagination.current_page', 2)
                ->where('pagination.has_more_pages', true)
        );

        // Test last page
        $response = $this->actingAs($user)->get('/transactions?page=3&per_page=5');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 2) // Only 2 transactions on the last page
                ->where('pagination.current_page', 3)
                ->where('pagination.has_more_pages', false)
        );

        // Test default pagination (15 per page)
        $response = $this->actingAs($user)->get('/transactions');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 12) // All transactions fit on one page
                ->where('pagination.current_page', 1)
                ->where('pagination.last_page', 1)
                ->where('pagination.per_page', 15)
                ->where('pagination.total', 12)
                ->where('pagination.has_more_pages', false)
        );
    }

    public function test_can_filter_transactions_by_ticker()
    {
        $user = User::factory()->create();
        $ticker1 = Ticker::factory()->create(['symbol' => 'AAPL', 'company_name' => 'Apple Inc.']);
        $ticker2 = Ticker::factory()->create(['symbol' => 'GOOGL', 'company_name' => 'Alphabet Inc.']);
        
        // Create transactions for different tickers
        Transaction::factory()->for($user)->for($ticker1)->count(3)->create();
        Transaction::factory()->for($user)->for($ticker2)->count(2)->create();

        // Filter by ticker symbol
        $response = $this->actingAs($user)->get('/transactions?ticker=AAPL');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 3)
                ->where('filters.ticker', 'AAPL')
        );

        // Filter by partial ticker name
        $response = $this->actingAs($user)->get('/transactions?ticker=Apple');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 3)
        );
    }

    public function test_can_filter_transactions_by_date_range()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        // Create transactions with different dates
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->create(['transaction_date' => '2024-01-15']);
            
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->create(['transaction_date' => '2024-02-15']);
            
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->create(['transaction_date' => '2024-03-15']);

        // Filter by date range
        $response = $this->actingAs($user)->get('/transactions?date_from=2024-02-01&date_to=2024-02-28');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 1)
                ->where('filters.date_from', '2024-02-01')
                ->where('filters.date_to', '2024-02-28')
        );

        // Filter from date only
        $response = $this->actingAs($user)->get('/transactions?date_from=2024-02-01');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 2) // Feb and Mar transactions
        );
    }

    public function test_can_change_page_length()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        // Create 8 transactions
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->count(8)
            ->create();

        // Test with 5 per page
        $response = $this->actingAs($user)->get('/transactions?per_page=5');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 5)
                ->where('pagination.per_page', 5)
                ->where('pagination.last_page', 2)
                ->where('filters.per_page', 5)
        );

        // Test with 10 per page
        $response = $this->actingAs($user)->get('/transactions?per_page=10');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 8)
                ->where('pagination.per_page', 10)
                ->where('pagination.last_page', 1)
        );
    }

    public function test_invalid_page_length_defaults_to_15()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        Transaction::factory()->for($user)->for($ticker)->count(3)->create();

        // Test with invalid per_page value
        $response = $this->actingAs($user)->get('/transactions?per_page=100');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->where('pagination.per_page', 15) // Should default to 15
                ->where('filters.per_page', 15)
        );
    }

    public function test_combined_filters_work_together()
    {
        $user = User::factory()->create();
        $ticker1 = Ticker::factory()->create(['symbol' => 'AAPL']);
        $ticker2 = Ticker::factory()->create(['symbol' => 'GOOGL']);
        
        // Create transactions with different tickers and dates
        Transaction::factory()
            ->for($user)
            ->for($ticker1)
            ->create(['transaction_date' => '2024-01-15']);
            
        Transaction::factory()
            ->for($user)
            ->for($ticker1)
            ->create(['transaction_date' => '2024-02-15']);
            
        Transaction::factory()
            ->for($user)
            ->for($ticker2)
            ->create(['transaction_date' => '2024-01-20']);

        // Filter by ticker and date range
        $response = $this->actingAs($user)->get('/transactions?ticker=AAPL&date_from=2024-02-01&per_page=5');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 1) // Only AAPL transaction from Feb
                ->where('filters.ticker', 'AAPL')
                ->where('filters.date_from', '2024-02-01')
                ->where('filters.per_page', 5)
        );
    }

    public function test_buy_transactions_show_current_market_performance()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create(['current_price' => 150.00]);
        
        // Create a BUY transaction
        $transaction = Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->buy()
            ->create([
                'price_per_share' => 100.00,
                'shares' => 10,
                'total_amount' => 1000.00,
            ]);

        $response = $this->actingAs($user)->get('/transactions');
        $response->assertStatus(200);
        
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 1)
                ->where('transactions.0.is_realized', false)
                ->where('transactions.0.transaction_type', 'buy')
                ->has('transactions.0.profit_loss')
                ->has('transactions.0.profit_loss_percentage')
                ->missing('transactions.0.realized_profit_loss')
                ->missing('transactions.0.realized_profit_loss_percentage')
        );
    }

    public function test_sell_transactions_show_realized_performance()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create(['current_price' => 150.00]);
        
        // Create a SELL transaction
        $transaction = Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->sell()
            ->create([
                'price_per_share' => 120.00, // Original purchase price
                'shares' => 10,
                'total_amount' => 1500.00, // Sale proceeds (10 shares * 150.00)
            ]);

        $response = $this->actingAs($user)->get('/transactions');
        $response->assertStatus(200);
        
        $response->assertInertia(fn (Assert $page) => 
            $page->component('Transactions/Index')
                ->has('transactions', 1)
                ->where('transactions.0.is_realized', true)
                ->where('transactions.0.transaction_type', 'sell')
                ->has('transactions.0.realized_profit_loss')
                ->has('transactions.0.realized_profit_loss_percentage')
        );
    }

    public function test_realized_profit_loss_calculation_for_sell_transactions()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->create([
                'transaction_type' => TransactionType::BUY,
                'price_per_share' => 100.00,
                'shares' => 10,
                'total_amount' => 1000.00,
                'transaction_date' => now()->subDays(30),
            ]);
        
        $sellTransaction = Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->sell()
            ->create([
                'price_per_share' => 120.00,
                'shares' => 10,
                'total_amount' => 1200.00,
                'transaction_date' => now(),
            ]);

        $expectedRealizedProfitLoss = 1200.00 - 1000.00;
        $expectedRealizedPercentage = (200.00 / 1000.00) * 100;

        $this->assertEquals($expectedRealizedProfitLoss, $sellTransaction->realized_profit_loss);
        $this->assertEquals($expectedRealizedPercentage, $sellTransaction->realized_profit_loss_percentage);
        $this->assertTrue($sellTransaction->is_realized);
    }

    public function test_realized_loss_calculation_for_sell_transactions()
    {
        $user = User::factory()->create();
        $ticker = Ticker::factory()->create();
        
        Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->create([
                'transaction_type' => TransactionType::BUY,
                'price_per_share' => 100.00,
                'shares' => 10,
                'total_amount' => 1000.00,
                'transaction_date' => now()->subDays(30),
            ]);
        
        $sellTransaction = Transaction::factory()
            ->for($user)
            ->for($ticker)
            ->sell()
            ->create([
                'price_per_share' => 80.00,
                'shares' => 10,
                'total_amount' => 800.00,
                'transaction_date' => now(),
            ]);

        $expectedRealizedLoss = 800.00 - 1000.00;
        $expectedRealizedPercentage = (-200.00 / 1000.00) * 100;

        $this->assertEquals($expectedRealizedLoss, $sellTransaction->realized_profit_loss);
        $this->assertEquals($expectedRealizedPercentage, $sellTransaction->realized_profit_loss_percentage);
        $this->assertTrue($sellTransaction->is_realized);
    }

    public function test_guest_cannot_view_transactions()
    {
        $response = $this->get('/transactions');
        $response->assertRedirect('/login');
    }

    public function test_user_can_create_transaction()
    {
        $transactionData = [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY->value,
            'transaction_date' => '2024-01-15',
            'shares' => 1000,
            'price_per_share' => 350.00,
            'total_charges' => 12250.00,
            'total_amount' => 362250.00,
        ];

        $response = $this->actingAs($this->user)
            ->post('/transactions', $transactionData);

        $response->assertRedirect('/transactions');
        $response->assertSessionHas('success', 'Transaction created successfully.');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY->value,
            'shares' => 1000,
            'price_per_share' => 350.00,
        ]);
    }

    public function test_user_can_only_view_their_own_transactions()
    {
        $otherUser = User::factory()->create();
        
        // Create transactions for both users
        $userTransaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
        ]);
        
        $otherTransaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'ticker_id' => $this->ticker->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get('/transactions');

        $response->assertInertia(fn ($page) => $page
            ->component('Transactions/Index')
            ->has('transactions', 1)
            ->where('transactions.0.id', $userTransaction->id)
        );
    }

    public function test_user_cannot_edit_other_users_transaction()
    {
        $otherUser = User::factory()->create();
        $otherTransaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'ticker_id' => $this->ticker->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/transactions/{$otherTransaction->id}/edit");

        $response->assertStatus(403);
    }

    public function test_transaction_validation_requires_all_fields()
    {
        $response = $this->actingAs($this->user)
            ->post('/transactions', []);

        $response->assertSessionHasErrors([
            'ticker_id',
            'transaction_type',
            'transaction_date',
            'shares',
            'price_per_share',
            'total_charges',
            'total_amount',
        ]);
    }

    public function test_transaction_validation_requires_positive_numbers()
    {
        $invalidData = [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'invalid_type',
            'transaction_date' => '2024-01-15',
            'shares' => -100,
            'price_per_share' => -50.00,
            'total_charges' => -1000.00,
            'total_amount' => -51000.00,
        ];

        $response = $this->actingAs($this->user)
            ->post('/transactions', $invalidData);

        $response->assertSessionHasErrors([
            'transaction_type',
            'shares',
            'price_per_share',
            'total_charges',
            'total_amount',
        ]);
    }
}
