<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticker extends Model
{
    use HasFactory;
    protected $fillable = [
        'symbol',
        'company_name',
        'sector',
    ];

    public function stockPrices(): HasMany
    {
        return $this->hasMany(StockPrice::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getCurrentPrice()
    {
        return $this->stockPrices()
            ->latest('price_date')
            ->first()?->closing_price ?? 0;
    }

    public function getCurrentPriceAttribute()
    {
        return $this->getCurrentPrice();
    }
}
