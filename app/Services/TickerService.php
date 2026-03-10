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

    public function getPaginatedTickers(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;
        $search = $filters['search'] ?? null;

        $query = Ticker::orderBy('symbol');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('symbol', 'like', '%' . $search . '%')
                  ->orWhere('company_name', 'like', '%' . $search . '%')
                  ->orWhere('sector', 'like', '%' . $search . '%');
            });
        }

        return $query->paginate($perPage);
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
