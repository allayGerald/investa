<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockPrice;
use App\Models\Ticker;
use Illuminate\Http\Request;

class TickerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tickers = Ticker::with(['stockPrices' => function ($query) {
            $query->latest('price_date')->limit(1);
        }])->get();

        // Add current_price to each ticker
        $tickers->each(function ($ticker) {
            $ticker->current_price = $ticker->current_price;
        });

        return response()->json($tickers);
    }

    /**
     * Update ticker price
     */
    public function updatePrice(Request $request, Ticker $ticker)
    {
        $validated = $request->validate([
            'closing_price' => 'required|numeric|min:0',
            'price_date' => 'required|date',
        ]);

        // Create or update the stock price
        StockPrice::updateOrCreate(
            [
                'ticker_id' => $ticker->id,
                'price_date' => $validated['price_date'],
            ],
            [
                'closing_price' => $validated['closing_price'],
            ]
        );

        $ticker->load(['stockPrices' => function ($query) {
            $query->latest('price_date')->limit(1);
        }]);

        return response()->json([
            'message' => 'Price updated successfully',
            'ticker' => $ticker,
        ]);
    }

    /**
     * Bulk update prices
     */
    public function bulkUpdatePrices(Request $request)
    {
        $validated = $request->validate([
            'updates' => 'required|array',
            'updates.*.ticker_id' => 'required|exists:tickers,id',
            'updates.*.closing_price' => 'required|numeric|min:0',
            'updates.*.price_date' => 'required|date',
        ]);

        foreach ($validated['updates'] as $update) {
            StockPrice::updateOrCreate(
                [
                    'ticker_id' => $update['ticker_id'],
                    'price_date' => $update['price_date'],
                ],
                [
                    'closing_price' => $update['closing_price'],
                ]
            );
        }

        return response()->json([
            'message' => 'Prices updated successfully',
            'updated_count' => count($validated['updates']),
        ]);
    }

    // Keep the other methods for future use
    public function store(Request $request) { /* Future implementation */ }
    public function show(string $id) { /* Future implementation */ }
    public function update(Request $request, string $id) { /* Future implementation */ }
    public function destroy(string $id) { /* Future implementation */ }
}
