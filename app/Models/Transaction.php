<?php

namespace App\Models;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Transaction Model
 * 
 * Represents a stock transaction (buy/sell) in the portfolio tracker.
 * 
 * @property int $id
 * @property int $user_id
 * @property int $ticker_id
 * @property TransactionType $transaction_type
 * @property \Carbon\Carbon $transaction_date
 * @property int $shares
 * @property float $price_per_share
 * @property float $total_amount
 * @property float $total_charges
 * @property float|null $funded_amount
 * @property string|null $control_number
 * @property string|null $bank_reference
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read User $user
 * @property-read Ticker $ticker
 * @property-read float $current_amount
 * @property-read float $profit_loss
 * @property-read float $profit_loss_percentage
 * @property-read float $broker_balance
 * @property-read bool $has_funding_difference
 */
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ticker_id',
        'transaction_type',
        'transaction_date',
        'shares',
        'price_per_share',
        'total_amount',
        'total_charges',
        'split_ratio_from',
        'split_ratio_to',
        'funded_amount',
        'control_number',
        'bank_reference',
    ];

    protected $casts = [
        'transaction_type' => TransactionType::class,
        'transaction_date' => 'date',
        'shares' => 'integer',
        'price_per_share' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_charges' => 'decimal:2',
        'funded_amount' => 'decimal:2',
        'split_ratio_from' => 'integer',
        'split_ratio_to' => 'integer',
    ];



    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }

    // Scopes
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeOrderByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderBy('transaction_date', $direction);
    }

    public function scopeTopPerformers(Builder $query, int $limit = 5): Builder
    {
        return $query->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
                    ->where('transaction_type', TransactionType::BUY)
                    ->orderByRaw('(shares * tickers.current_price - total_amount) / total_amount DESC')
                    ->limit($limit);
    }

    public function scopeBuyTransactions(Builder $query): Builder
    {
        return $query->where('transaction_type', TransactionType::BUY);
    }

    public function scopeSellTransactions(Builder $query): Builder
    {
        return $query->where('transaction_type', TransactionType::SELL);
    }

    public function scopeSplitTransactions(Builder $query): Builder
    {
        return $query->where('transaction_type', TransactionType::SPLIT);
    }

    /**
     * Get realized profit/loss for sell transactions
     * For sell transactions, this represents the actual profit/loss from the sale
     */
    public function getRealizedProfitLossAttribute(): float
    {
        if ($this->transaction_type === TransactionType::SELL) {
            // Calculate average cost basis from previous buy transactions
            $averageCostBasis = $this->getAverageCostBasis();
            
            if ($averageCostBasis > 0) {
                // Sale proceeds (total_amount) minus cost basis
                $costBasis = $this->shares * $averageCostBasis;
                return $this->total_amount - $costBasis;
            }
            
            // Fallback: if no cost basis available, return 0
            return 0.0;
        }
        
        // For buy transactions, return current market-based profit/loss
        return $this->profit_loss;
    }

    /**
     * Calculate average cost basis for sell transactions
     */
    private function getAverageCostBasis(): float
    {
        // Get all buy transactions for the same ticker before this sell date
        $buyTransactions = self::where('ticker_id', $this->ticker_id)
            ->where('transaction_type', TransactionType::BUY)
            ->where('transaction_date', '<=', $this->transaction_date)
            ->get();

        if ($buyTransactions->isEmpty()) {
            return 0.0;
        }

        // Calculate weighted average cost
        $totalShares = $buyTransactions->sum('shares');
        $totalCost = $buyTransactions->sum(function ($transaction) {
            return $transaction->shares * $transaction->price_per_share;
        });

        return $totalShares > 0 ? $totalCost / $totalShares : 0.0;
    }

    /**
     * Get realized profit/loss percentage for sell transactions
     */
    public function getRealizedProfitLossPercentageAttribute(): float
    {
        if ($this->transaction_type === TransactionType::SELL) {
            $averageCostBasis = $this->getAverageCostBasis();
            
            if ($averageCostBasis > 0) {
                $totalCostBasis = $this->shares * $averageCostBasis;
                if ($totalCostBasis > 0) {
                    return (($this->total_amount - $totalCostBasis) / $totalCostBasis) * 100;
                }
            }
            
            // Fallback: if no cost basis available, return 0
            return 0.0;
        }
        
        // For buy transactions, return current market-based percentage
        return $this->profit_loss_percentage;
    }

    /**
     * Check if this transaction shows realized performance
     */
    public function getIsRealizedAttribute(): bool
    {
        return $this->transaction_type === TransactionType::SELL;
    }

    public function scopeByType(Builder $query, TransactionType $type): Builder
    {
        return $query->where('transaction_type', $type);
    }

    public function scopeWithCalculatedFields(Builder $query): Builder
    {
        return $query->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->addSelect([
                'transactions.*',
                'tickers.symbol as ticker_symbol',
                'tickers.company_name as ticker_company_name', 
                'tickers.current_price as ticker_current_price',
                DB::raw('(transactions.shares * tickers.current_price) as current_amount'),
                DB::raw('(transactions.shares * tickers.current_price - transactions.total_amount) as profit_loss'),
                DB::raw('CASE 
                    WHEN transactions.total_amount > 0 
                    THEN ROUND(((transactions.shares * tickers.current_price - transactions.total_amount) / transactions.total_amount) * 100, 2)
                    ELSE 0 
                END as profit_loss_percentage')
            ]);
    }

    public function scopeForTicker(Builder $query, int $tickerId): Builder
    {
        return $query->where('ticker_id', $tickerId);
    }

    public function scopeWithStockSummary(Builder $query, int $tickerId): Builder
    {
        return $query->where('ticker_id', $tickerId)
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->addSelect([
                'transactions.*',
                'tickers.symbol as ticker_symbol',
                'tickers.company_name as ticker_company_name',
                'tickers.sector as ticker_sector',
                'tickers.current_price as ticker_current_price',
                // Net shares calculation (buys - sells)
                DB::raw("CASE 
                    WHEN transactions.transaction_type = 'buy' THEN transactions.shares 
                    ELSE -transactions.shares 
                END as net_shares"),
                // Investment amount calculation (buy costs - sell proceeds)
                DB::raw("CASE 
                    WHEN transactions.transaction_type = 'buy' THEN transactions.total_amount 
                    ELSE -transactions.total_amount 
                END as net_investment"),
                // Total charges
                'transactions.total_charges',
                // Current value for this transaction
                DB::raw("CASE 
                    WHEN transactions.transaction_type = 'buy' 
                    THEN (transactions.shares * tickers.current_price)
                    ELSE 0 
                END as current_value")
            ]);
    }
    // Accessors
    protected function currentAmount(): Attribute
    {
        return Attribute::make(
            get: fn (): float => $this->shares * ($this->ticker?->current_price ?? 0)
        );
    }

    protected function profitLoss(): Attribute
    {
        return Attribute::make(
            get: fn (): float => $this->current_amount - $this->total_amount
        );
    }

    protected function profitLossPercentage(): Attribute
    {
        return Attribute::make(
            get: fn (): float => $this->total_amount > 0 
                ? round(($this->profit_loss / $this->total_amount) * 100, 2)
                : 0.0
        );
    }

    // Helper Methods
    public function isBuy(): bool
    {
        return $this->transaction_type === TransactionType::BUY;
    }

    public function isSell(): bool
    {
        return $this->transaction_type === TransactionType::SELL;
    }

    public function isSplit(): bool
    {
        return $this->transaction_type === TransactionType::SPLIT;
    }

    public function getTypeLabel(): string
    {
        return $this->transaction_type->label();
    }

    public function getTypeColor(): string
    {
        return $this->transaction_type->color();
    }

    public function getGrossAmount(): float
    {
        return $this->shares * $this->price_per_share;
    }

    public function isProfit(): bool
    {
        return $this->profit_loss > 0;
    }

    public function isLoss(): bool
    {
        return $this->profit_loss < 0;
    }

    /**
     * Check if there's a difference between funded amount and transaction cost
     */
    public function hasFundingDifference(): bool
    {
        return $this->funded_amount !== null && $this->funded_amount != $this->total_amount;
    }

    /**
     * Get the balance at broker (funded amount - transaction cost)
     * Returns 0 if no funded_amount is set
     */
    public function getBrokerBalanceAttribute(): float
    {
        if ($this->funded_amount === null) {
            return 0.0;
        }
        return (float) $this->funded_amount - (float) $this->total_amount;
    }

    /**
     * Accessor for has_funding_difference
     */
    public function getHasFundingDifferenceAttribute(): bool
    {
        return $this->hasFundingDifference();
    }
}
