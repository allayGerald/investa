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
        'transaction_date',
        'shares_bought',
        'price_per_share',
        'total_amount_paid',
        'total_charges',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'shares_bought' => 'integer',
        'price_per_share' => 'decimal:2',
        'total_amount_paid' => 'decimal:2',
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

    public function scopeWithTickerAndPrice(Builder $query): Builder
    {
        return $query->with(['ticker.stockPrices' => function ($query) {
            $query->latest('price_date')->limit(1);
        }]);
    }

    public function scopeOrderByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderBy('transaction_date', $direction);
    }

    public function scopeTopPerformers(Builder $query, int $limit = 5): Builder
    {
        return $query->orderByRaw('(shares_bought * (SELECT closing_price FROM stock_prices WHERE ticker_id = transactions.ticker_id ORDER BY price_date DESC LIMIT 1) - total_amount_paid) / total_amount_paid DESC')
                    ->limit($limit);
    }
    public function currentAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->shares_bought * $this->ticker->current_price
        );
    }

    public function profitLoss(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->current_amount - $this->total_amount_paid
        );
    }

    public function profitLossPercentage(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->total_amount_paid > 0 
                ? round(($this->profit_loss / $this->total_amount_paid) * 100, 2)
                : 0
        );
    }
}
