<?php

namespace App\Services;

use App\Models\StockPrice;
use App\Models\Ticker;
use Illuminate\Database\Eloquent\Collection;

class TickerService
{
    public function getAllTickers(): Collection
    {
        return Ticker::with(['stockPrices' => function ($query) {
            $query->latest('price_date')->limit(1);
        }])
        ->orderBy('symbol')
        ->get();
    }

    public function updateTickerPrice(Ticker $ticker, float $price): StockPrice
    {
        return $ticker->stockPrices()->create([
            'closing_price' => $price,
            'price_date' => now(),
        ]);
    }

    public function bulkUpdatePrices(array $priceUpdates): array
    {
        $results = [];
        
        foreach ($priceUpdates as $update) {
            $ticker = Ticker::find($update['ticker_id']);
            if ($ticker) {
                $stockPrice = $this->updateTickerPrice($ticker, $update['price']);
                $results[] = [
                    'ticker_id' => $ticker->id,
                    'symbol' => $ticker->symbol,
                    'price' => $stockPrice->closing_price,
                    'updated_at' => $stockPrice->created_at,
                ];
            }
        }

        return $results;
    }
}
