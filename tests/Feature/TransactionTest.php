<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Ticker;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_authenticated_user_can_view_transactions_index()
    {
        $response = $this->actingAs($this->user)
            ->get('/transactions');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Transactions/Index')
            ->has('transactions')
        );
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
            'transaction_type' => 'buy',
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
            'transaction_type' => 'buy',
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
