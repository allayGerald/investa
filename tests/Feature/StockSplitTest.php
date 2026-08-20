<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Ticker;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PortfolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockSplitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Ticker $ticker;
    private PortfolioService $portfolioService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->ticker = Ticker::factory()->create([
            'symbol' => 'CRDB',
            'company_name' => 'CRDB Bank PLC',
            'sector' => 'Banking',
            'current_price' => 250.00,
        ]);
        $this->portfolioService = new PortfolioService();
    }

    public function test_split_transaction_can_be_created(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions', [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'split',
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
            'price_per_share' => 0,
            'total_amount' => 0,
            'total_charges' => 0,
            'split_ratio_from' => 1,
            'split_ratio_to' => 2,
        ]);

        $response->assertRedirect('/transactions');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'split',
            'split_ratio_from' => 1,
            'split_ratio_to' => 2,
            'shares' => 1000,
            'price_per_share' => 0,
        ]);
    }

    public function test_split_validation_requires_ratio_fields(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions', [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'split',
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
            'price_per_share' => 0,
            'total_amount' => 0,
            'total_charges' => 0,
        ]);

        $response->assertSessionHasErrors(['split_ratio_from', 'split_ratio_to']);
    }

    public function test_split_ratio_to_must_be_greater_than_from(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions', [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'split',
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
            'price_per_share' => 0,
            'total_amount' => 0,
            'total_charges' => 0,
            'split_ratio_from' => 2,
            'split_ratio_to' => 2,
        ]);

        $response->assertSessionHasErrors('split_ratio_to');
    }

    public function test_buy_transaction_does_not_require_split_fields(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions', [
            'ticker_id' => $this->ticker->id,
            'transaction_type' => 'buy',
            'transaction_date' => '2024-06-01',
            'shares' => 100,
            'price_per_share' => 500.00,
            'total_amount' => 50850.00,
            'total_charges' => 850.00,
        ]);

        $response->assertRedirect('/transactions');
        $response->assertSessionHasNoErrors();
    }

    public function test_fifo_cost_basis_adjusts_for_split(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        $details = $this->portfolioService->getStockDetails($this->user, $this->ticker->id);

        $this->assertEquals(2000, $details['total_shares']);
        $this->assertEqualsWithDelta(500000.00, $details['cost_basis_remaining'], 0.01);
    }

    public function test_fifo_sell_after_split_uses_adjusted_cost(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-07-01',
            'shares' => 500,
            'price_per_share' => 300.00,
            'total_amount' => 150000.00,
            'total_charges' => 0,
        ]);

        $details = $this->portfolioService->getStockDetails($this->user, $this->ticker->id);

        $this->assertEquals(1500, $details['total_shares']);

        $expectedCostBasisSold = 500 * 250.00;
        $expectedRealizedPL = 150000.00 - $expectedCostBasisSold;
        $this->assertEqualsWithDelta($expectedRealizedPL, $details['realized_profit_loss'], 0.01);
    }

    public function test_fifo_sell_before_split_uses_original_cost(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-03-01',
            'shares' => 200,
            'price_per_share' => 600.00,
            'total_amount' => 120000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 800,
        ]);

        $details = $this->portfolioService->getStockDetails($this->user, $this->ticker->id);

        $this->assertEquals(1600, $details['total_shares']);

        $expectedCostBasisSold = 200 * 500.00;
        $expectedRealizedPL = 120000.00 - $expectedCostBasisSold;
        $this->assertEqualsWithDelta($expectedRealizedPL, $details['realized_profit_loss'], 0.01);
    }

    public function test_multiple_buys_then_split_then_sell(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 500,
            'price_per_share' => 400.00,
            'total_amount' => 200000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-02-01',
            'shares' => 500,
            'price_per_share' => 600.00,
            'total_amount' => 300000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-07-01',
            'shares' => 1000,
            'price_per_share' => 300.00,
            'total_amount' => 300000.00,
            'total_charges' => 0,
        ]);

        $details = $this->portfolioService->getStockDetails($this->user, $this->ticker->id);

        $this->assertEquals(1000, $details['total_shares']);

        $costBasisSold = 200000.00;
        $expectedRealizedPL = 300000.00 - $costBasisSold;
        $this->assertEqualsWithDelta($expectedRealizedPL, $details['realized_profit_loss'], 0.01);
    }

    public function test_projected_fifo_sell_accounts_for_split(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        $result = $this->portfolioService->calculateProjectedFifoSell(
            $this->user,
            $this->ticker->id,
            500,
            300.00
        );

        $this->assertTrue($result['success']);
        $this->assertEquals(2000, $result['available_shares']);
        $this->assertEquals(500, $result['shares_to_sell']);

        $expectedCostBasis = 500 * 250.00;
        $this->assertEqualsWithDelta($expectedCostBasis, $result['cost_basis'], 0.01);
    }

    public function test_realized_pl_summary_accounts_for_split(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-07-01',
            'shares' => 500,
            'price_per_share' => 300.00,
            'total_amount' => 150000.00,
            'total_charges' => 0,
        ]);

        $summary = $this->portfolioService->getRealizedProfitLossSummary($this->user);

        $expectedCostBasis = 500 * 250.00;
        $expectedRealizedPL = 150000.00 - $expectedCostBasis;

        $this->assertEqualsWithDelta($expectedRealizedPL, $summary['total_realized_profit_loss'], 0.01);
        $this->assertEquals(1, $summary['total_sell_transactions']);
    }

    public function test_portfolio_summary_with_split(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        $summary = $this->portfolioService->getPortfolioSummary($this->user);

        $this->assertEqualsWithDelta(500000.00, $summary['total_investment'], 0.01);
    }

    public function test_split_does_not_affect_total_investment(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->split(1, 2)->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_date' => '2024-06-01',
            'shares' => 1000,
        ]);

        $holdings = $this->portfolioService->getHoldingsByTicker($this->user);
        $holding = $holdings->first();

        $this->assertNotNull($holding);
        $this->assertEquals(2000, (int) $holding['total_shares']);
        $this->assertEqualsWithDelta(500000.00, (float) $holding['total_investment'], 0.01);
    }

    public function test_no_split_transactions_unchanged_behavior(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::BUY,
            'transaction_date' => '2024-01-01',
            'shares' => 1000,
            'price_per_share' => 500.00,
            'total_amount' => 500000.00,
            'total_charges' => 0,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'ticker_id' => $this->ticker->id,
            'transaction_type' => TransactionType::SELL,
            'transaction_date' => '2024-03-01',
            'shares' => 200,
            'price_per_share' => 600.00,
            'total_amount' => 120000.00,
            'total_charges' => 0,
        ]);

        $details = $this->portfolioService->getStockDetails($this->user, $this->ticker->id);

        $this->assertEquals(800, $details['total_shares']);
        $expectedCostBasisSold = 200 * 500.00;
        $expectedRealizedPL = 120000.00 - $expectedCostBasisSold;
        $this->assertEqualsWithDelta($expectedRealizedPL, $details['realized_profit_loss'], 0.01);
    }
}
