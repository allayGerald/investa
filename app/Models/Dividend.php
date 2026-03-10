<?php

namespace App\Models;

use App\Enums\DividendType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dividend extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ticker_id',
        'ex_dividend_date',
        'record_date',
        'payment_date',
        'amount_per_share',
        'shares_held',
        'total_amount',
        'dividend_type',
        'tax_withheld',
        'net_amount',
        'wap_at_ex_date',
        'yield_on_cost_gross',
        'yield_on_cost_net',
        'notes',
        'is_reinvested',
        'reinvestment_transaction_id',
    ];

    protected $casts = [
        'ex_dividend_date' => 'date',
        'record_date' => 'date',
        'payment_date' => 'date',
        'amount_per_share' => 'decimal:4',
        'shares_held' => 'integer',
        'total_amount' => 'decimal:2',
        'dividend_type' => DividendType::class,
        'tax_withheld' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'wap_at_ex_date' => 'decimal:4',
        'yield_on_cost_gross' => 'decimal:4',
        'yield_on_cost_net' => 'decimal:4',
        'is_reinvested' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }

    public function reinvestmentTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reinvestment_transaction_id');
    }
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeForTicker(Builder $query, int $tickerId): Builder
    {
        return $query->where('ticker_id', $tickerId);
    }

    public function scopeByType(Builder $query, DividendType $type): Builder
    {
        return $query->where('dividend_type', $type);
    }

    public function scopeInDateRange(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('ex_dividend_date', [$startDate, $endDate]);
    }

    public function scopeOrderByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderBy('ex_dividend_date', $direction);
    }

    public function scopeReinvested(Builder $query): Builder
    {
        return $query->where('is_reinvested', true);
    }

    public function scopeNotReinvested(Builder $query): Builder
    {
        return $query->where('is_reinvested', false);
    }

    public function scopeWithTickerInfo(Builder $query): Builder
    {
        return $query->join('tickers', 'dividends.ticker_id', '=', 'tickers.id')
            ->addSelect([
                'dividends.*',
                'tickers.symbol as ticker_symbol',
                'tickers.company_name as ticker_company_name',
                'tickers.sector as ticker_sector',
                'tickers.current_price as ticker_current_price',
            ]);
    }

    public function scopeLastTwelveMonths(Builder $query): Builder
    {
        return $query->where('ex_dividend_date', '>=', now()->subYear());
    }

    public function getTypeLabel(): string
    {
        return $this->dividend_type->label();
    }

    public function getTypeColor(): string
    {
        return $this->dividend_type->color();
    }

    public function getNetAmount(): float
    {
        return $this->net_amount ?? ($this->total_amount - ($this->tax_withheld ?? 0));
    }

    public function isRegularDividend(): bool
    {
        return $this->dividend_type === DividendType::REGULAR;
    }

    public function isSpecialDividend(): bool
    {
        return $this->dividend_type === DividendType::SPECIAL;
    }
}
