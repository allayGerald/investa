<?php

namespace App\Http\Controllers;

use App\Http\Resources\StockDetailResource;
use App\Http\Resources\TransactionResource;
use App\Models\Ticker;
use App\Services\DividendService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class StockController extends Controller
{
    public function __construct(
        private PortfolioService $portfolioService,
        private DividendService $dividendService
    ) {}

    public function show(Request $request, int $ticker): InertiaResponse
    {
        $user = $request->user();
        
        $stockDetails = $this->portfolioService->getStockDetails($user, $ticker);
        
        if (empty($stockDetails)) {
            abort(404, 'Stock not found in your portfolio');
        }
        
        $recentTransactions = $this->portfolioService->getStockTransactionHistory($user, $ticker, 5);
        $dividendMetrics = $this->dividendService->getTickerDividendMetrics($user, $ticker);
        $recentDividends = $this->dividendService->getRecentDividendsForTicker($user, $ticker, 5);
        
        // All-time dividend totals for this ticker
        $allTimeDividends = $this->dividendService->getAllTimeDividendTotals($user, $ticker);
        $stockDetails['total_dividends_gross'] = $allTimeDividends['total_gross'];
        $stockDetails['total_dividends_net'] = $allTimeDividends['total_net'];
        $stockDetails['dividend_payment_count'] = $allTimeDividends['payment_count'];

        // Compute total return (unrealized + realized + dividends)
        $totalReturn = $stockDetails['unrealized_profit_loss'] 
            + $stockDetails['realized_profit_loss'] 
            + $allTimeDividends['total_net'];
        $totalInvested = $stockDetails['total_buy_cost_with_charges'];
        $totalReturnPercentage = $totalInvested > 0 ? ($totalReturn / $totalInvested) * 100 : 0;
        $stockDetails['total_return'] = round($totalReturn, 2);
        $stockDetails['total_return_percentage'] = round($totalReturnPercentage, 2);

        $stockResource = new StockDetailResource($stockDetails);
        $transactionResources = TransactionResource::collection($recentTransactions);
        
        return Inertia::render('Stocks/Show', [
            'stock' => $stockResource->resolve(),
            'recentTransactions' => $transactionResources->resolve(),
            'totalTransactions' => $stockDetails['total_transactions'],
            'dividendMetrics' => $dividendMetrics,
            'recentDividends' => $recentDividends->map(fn ($d) => [
                'id' => $d->id,
                'ex_dividend_date' => $d->ex_dividend_date->format('Y-m-d'),
                'payment_date' => $d->payment_date?->format('Y-m-d'),
                'dividend_type' => $d->dividend_type->value,
                'amount_per_share' => (float) $d->amount_per_share,
                'shares_held' => $d->shares_held,
                'total_amount' => (float) $d->total_amount,
                'net_amount' => (float) $d->getNetAmount(),
                'yield_on_cost_gross' => (float) $d->yield_on_cost_gross,
                'yield_on_cost_net' => (float) $d->yield_on_cost_net,
            ])->values()->all(),
        ]);
    }

    /**
     * Get transaction history for a specific stock (API endpoint)
     */
    public function transactions(Request $request, int $ticker): JsonResponse
    {
        $user = $request->user();
        
        // Verify user owns this stock first (security check)
        $stockDetails = $this->portfolioService->getStockDetails($user, $ticker);
        
        if (empty($stockDetails)) {
            return response()->json([
                'message' => 'Stock not found in your portfolio'
            ], 404);
        }
        
        $filters = $request->only(['per_page']);
        
        // Validate per_page parameter
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
            if (!in_array($filters['per_page'], [5, 10, 15, 25, 50]) || $filters['per_page'] > 50) {
                $filters['per_page'] = 15; // Default fallback
            }
        }
        
        // Get paginated transaction history
        $transactions = $this->portfolioService->getPaginatedStockTransactionHistory($user, $ticker, $filters);
        
        return response()->json([
            'transactions' => TransactionResource::collection($transactions)->resolve(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
                'has_more_pages' => $transactions->hasMorePages(),
                'links' => $transactions->linkCollection(),
            ],
            'stock_info' => [
                'symbol' => $stockDetails['symbol'],
                'company_name' => $stockDetails['company_name'],
                'sector' => $stockDetails['sector']
            ]
        ]);
    }

    /**
     * Show paginated transactions page for a specific stock
     */
    public function transactionsPage(Request $request, int $ticker)
    {
        $user = $request->user();
        
        // Verify user owns this stock first (security check)
        $stockDetails = $this->portfolioService->getStockDetails($user, $ticker);
        
        if (empty($stockDetails)) {
            abort(404, 'Stock not found in your portfolio');
        }
        
        $filters = $request->only(['per_page']);
        
        // Validate per_page parameter
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
            if (!in_array($filters['per_page'], [5, 10, 15, 25, 50])) {
                $filters['per_page'] = 15; // Default fallback
            }
        }
        
        // Get paginated transaction history
        $transactions = $this->portfolioService->getPaginatedStockTransactionHistory($user, $ticker, $filters);
        
        return Inertia::render('Stocks/Transactions', [
            'transactions' => TransactionResource::collection($transactions)->resolve(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
                'has_more_pages' => $transactions->hasMorePages(),
                'links' => $transactions->linkCollection(),
            ],
            'stock_info' => [
                'symbol' => $stockDetails['symbol'],
                'company_name' => $stockDetails['company_name'],
                'sector' => $stockDetails['sector']
            ],
            'ticker_id' => $ticker,
        ]);
    }
}
