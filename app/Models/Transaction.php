<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'shares' => 'integer',
        'price_per_share' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_charges' => 'decimal:2',
    ];

    protected $appends = [
        'current_amount',
        'profit_loss',
        'profit_loss_percentage',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }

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
                    ->where('transaction_type', 'buy')
                    ->orderByRaw('(shares * tickers.current_price - total_amount) / total_amount DESC')
                    ->limit($limit);
    }

    public function scopeBuyTransactions(Builder $query): Builder
    {
        return $query->where('transaction_type', 'buy');
    }

    public function scopeSellTransactions(Builder $query): Builder
    {
        return $query->where('transaction_type', 'sell');
    }
    public function currentAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->shares * ($this->ticker->current_price ?? 0)
        );
    }

    public function profitLoss(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->current_amount - $this->total_amount
        );
    }

    public function profitLossPercentage(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->total_amount > 0 
                ? round(($this->profit_loss / $this->total_amount) * 100, 2)
                : 0
        );
    }

    public function isBuy(): bool
    {
        return $this->transaction_type === 'buy';
    }

    public function isSell(): bool
    {
        return $this->transaction_type === 'sell';
    }
}
