<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\Ticker;
use Illuminate\Http\Request;

class TickerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tickers = Ticker::all();
        return response()->json($tickers);
    }

    /**
     * Update ticker price
     */
    public function updatePrice(Request $request, Ticker $ticker)
    {
        $validated = $request->validate([
            'current_price' => 'required|numeric|min:0',
        ]);

        $ticker->update([
            'current_price' => $validated['current_price']
        ]);

        return response()->json([
            'message' => 'Price updated successfully',
            'ticker' => $ticker->fresh(),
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
            'updates.*.current_price' => 'required|numeric|min:0',
        ]);

        $updatedCount = 0;
        foreach ($validated['updates'] as $update) {
            $ticker = Ticker::find($update['ticker_id']);
            if ($ticker && $ticker->update(['current_price' => $update['current_price']])) {
                $updatedCount++;
            }
        }

        return response()->json([
            'message' => 'Prices updated successfully',
            'updated_count' => $updatedCount,
        ]);
    }

    // Keep the other methods for future use
    public function store(Request $request) { /* Future implementation */ }
    public function show(string $id) { /* Future implementation */ }
    public function update(Request $request, string $id) { /* Future implementation */ }
    public function destroy(string $id) { /* Future implementation */ }
}
