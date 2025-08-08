<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockPrice extends Model
{
    use HasFactory;
    protected $fillable = [
        'ticker_id',
        'closing_price',
        'price_date',
    ];

    protected $casts = [
        'closing_price' => 'decimal:2',
        'price_date' => 'date',
    ];

    public function ticker(): BelongsTo
    {
        return $this->belongsTo(Ticker::class);
    }

    public function scopeLatest($query)
    {
        return $query->orderBy('price_date', 'desc');
    }
}
