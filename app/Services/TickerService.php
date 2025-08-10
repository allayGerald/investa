<?php

namespace App\Services;


use App\Models\Ticker;
use Illuminate\Database\Eloquent\Collection;

class TickerService
{
    public function getAllTickers(): Collection
    {
        return Ticker::orderBy('symbol')->get();
    }

    public function updateTickerPrice(Ticker $ticker, float $price): bool
    {
        return $ticker->update(['current_price' => $price]);
    }

    public function bulkUpdatePrices(array $priceUpdates): array
    {
        $results = [];

        foreach ($priceUpdates as $update) {
            $ticker = Ticker::find($update['ticker_id']);
            if ($ticker) {
                $updated = $this->updateTickerPrice($ticker, $update['price']);
                if ($updated) {
                    $results[] = [
                        'ticker_id'  => $ticker->id,
                        'symbol'     => $ticker->symbol,
                        'price'      => $ticker->current_price,
                        'updated_at' => $ticker->updated_at,
                    ];
                }
            }

            return $results;
        }
    }
}
