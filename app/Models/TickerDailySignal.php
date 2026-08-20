<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TickerDailySignal extends Model
{
    protected $fillable = [
        'ticker_id',
        'trading_date',
        'price',
        'ma_short',
        'ma_long',
        'rvol',
        'volatility_pct',
        'nearest_support',
        'nearest_resistance',
        'trend_state',
        'momentum_state',
        'order_state',
        'order_confirmed',
        'condition_tags',
        'obs_count',
        'fwd_return_1d',
        'fwd_return_5d',
        'fwd_return_20d',
    ];

    protected $casts = [
        'trading_date' => 'date:Y-m-d',
        'price' => 'decimal:2',
        'ma_short' => 'decimal:2',
        'ma_long' => 'decimal:2',
        'rvol' => 'decimal:2',
        'volatility_pct' => 'decimal:2',
        'nearest_support' => 'decimal:2',
        'nearest_resistance' => 'decimal:2',
        'order_confirmed' => 'boolean',
        'condition_tags' => 'array',
        'obs_count' => 'integer',
        'fwd_return_1d' => 'decimal:2',
        'fwd_return_5d' => 'decimal:2',
        'fwd_return_20d' => 'decimal:2',
    ];

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }
}
