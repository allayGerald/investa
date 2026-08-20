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
        'current_price',
    ];

    protected $casts = [
        'current_price' => 'decimal:2',
    ];



    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function dividends(): HasMany
    {
        return $this->hasMany(Dividend::class);
    }

    public function dailyPrices(): HasMany
    {
        return $this->hasMany(TickerDailyPrice::class);
    }

    public function dailySignals(): HasMany
    {
        return $this->hasMany(TickerDailySignal::class);
    }


}
