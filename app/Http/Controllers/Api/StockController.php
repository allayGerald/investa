<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Ticker;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(
        private PortfolioService $portfolioService
    ) {}

    /**
     * Get detailed stock information
     */
    public function show(Request $request, int $tickerId): JsonResponse
    {
        $user = $request->user();
        
        // Get comprehensive stock details
        $stockDetails = $this->portfolioService->getStockDetails($user, $tickerId);
        
        if (empty($stockDetails)) {
            return response()->json([
                'message' => 'Stock not found in your portfolio'
            ], 404);
        }
        
        return response()->json([
            'stock' => $stockDetails
        ]);
    }

    /**
     * Get transaction history for a specific stock
     */
    public function transactions(Request $request, int $tickerId): JsonResponse
    {
        $user = $request->user();
        
        // Verify user owns this stock first (security check)
        $stockDetails = $this->portfolioService->getStockDetails($user, $tickerId);
        
        if (empty($stockDetails)) {
            return response()->json([
                'message' => 'Stock not found in your portfolio'
            ], 404);
        }
        
        // Get transaction history with pagination
        $perPage = min((int) $request->get('per_page', 20), 50); // Max 50 for performance
        $transactions = $this->portfolioService->getStockTransactionHistory($user, $tickerId, $perPage);
        
        return response()->json([
            'transactions' => TransactionResource::collection($transactions)->resolve(),
            'stock_info' => [
                'symbol' => $stockDetails['symbol'],
                'company_name' => $stockDetails['company_name'],
                'sector' => $stockDetails['sector']
            ]
        ]);
    }

    /**
     * Get basic stock info by symbol (for search/autocomplete)
     * Returns public ticker information only
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json(['tickers' => []]);
        }
        
        $tickers = Ticker::where('symbol', 'LIKE', "%{$query}%")
            ->orWhere('company_name', 'LIKE', "%{$query}%")
            ->select('id', 'symbol', 'company_name', 'sector', 'current_price')
            ->limit(10)
            ->get();
            
        return response()->json(['tickers' => $tickers]);
    }
}
