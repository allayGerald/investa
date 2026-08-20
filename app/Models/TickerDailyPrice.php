<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TickerDailyPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticker_id',
        'trading_date',
        'opening_price',
        'previous_close',
        'closing_price',
        'high',
        'low',
        'turnover',
        'market_cap',
        'deals',
        'volume',
        'normal_board_volume',
        'block_trade_volume',
        'outstanding_bids',
        'outstanding_offers',
    ];

    protected $casts = [
        'trading_date' => 'date:Y-m-d',
        'opening_price' => 'decimal:2',
        'previous_close' => 'decimal:2',
        'closing_price' => 'decimal:2',
        'high' => 'decimal:2',
        'low' => 'decimal:2',
        'turnover' => 'decimal:2',
        'market_cap' => 'decimal:2',
        'deals' => 'integer',
        'volume' => 'integer',
        'normal_board_volume' => 'integer',
        'block_trade_volume' => 'integer',
        'outstanding_bids' => 'integer',
        'outstanding_offers' => 'integer',
    ];

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }
}
