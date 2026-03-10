<?php

namespace App\Http\Controllers;

use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RealizedProfitLossController extends Controller
{
    protected $portfolioService;

    public function __construct(PortfolioService $portfolioService)
    {
        $this->portfolioService = $portfolioService;
    }

    /**
     * Display the realized profit/loss page
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page', 'page']);
        $filters['per_page'] = $filters['per_page'] ?? 10;
        
        $realizedProfitLoss = $this->portfolioService->getPaginatedRealizedProfitLoss($request->user(), $filters);
        $summary = $this->portfolioService->getRealizedProfitLossSummary($request->user());
        $currentHoldings = $this->portfolioService->getHoldingsByTicker($request->user());
        
        return Inertia::render('RealizedProfitLoss/Index', [
            'realizedProfitLoss' => $realizedProfitLoss,
            'summary' => $summary,
            'filters' => $filters,
            'currentHoldings' => $currentHoldings,
        ]);
    }

    /**
     * API endpoint for realized profit/loss data
     */
    public function apiIndex(Request $request)
    {
        $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page', 'page']);
        $filters['per_page'] = $filters['per_page'] ?? 10;
        
        $realizedProfitLoss = $this->portfolioService->getPaginatedRealizedProfitLoss($request->user(), $filters);
        $summary = $this->portfolioService->getRealizedProfitLossSummary($request->user());
        
        return response()->json([
            'data' => $realizedProfitLoss,
            'summary' => $summary,
        ]);
    }

    /**
     * Export realized profit/loss data
     */
    public function export(Request $request)
    {
        $format = $request->get('format', 'csv');
        $filters = $request->only(['search', 'sort_by', 'sort_direction']);
        
        // Get all data for export (no pagination)
        $allFilters = array_merge($filters, ['per_page' => 10000]);
        $realizedProfitLoss = $this->portfolioService->getPaginatedRealizedProfitLoss($request->user(), $allFilters);
        $summary = $this->portfolioService->getRealizedProfitLossSummary($request->user());
        
        if ($format === 'csv') {
            return $this->exportCsv($realizedProfitLoss['data'], $summary);
        }
        
        // PDF export would be implemented here
        return response()->json(['error' => 'PDF export not yet implemented'], 501);
    }

    /**
     * Export data as CSV
     */
    private function exportCsv($data, $summary)
    {
        $filename = 'realized-profit-loss-' . date('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($data, $summary) {
            $file = fopen('php://output', 'w');
            
            // Add summary header
            fputcsv($file, ['Realized Profit/Loss Summary - Generated ' . date('Y-m-d H:i:s')]);
            fputcsv($file, ['Total Realized P/L', number_format($summary['total_realized_profit_loss'], 2)]);
            fputcsv($file, ['Total Sell Proceeds', number_format($summary['total_sell_proceeds'], 2)]);
            fputcsv($file, ['Total Cost Basis', number_format($summary['total_cost_basis'], 2)]);
            fputcsv($file, ['Total Transactions', $summary['total_sell_transactions']]);
            fputcsv($file, []); // Empty row
            
            // Add transaction headers
            fputcsv($file, [
                'Date',
                'Ticker',
                'Company',
                'Shares Sold',
                'Price per Share',
                'Sell Proceeds',
                'Cost Basis',
                'Buy Charges',
                'Sell Charges',
                'Total Charges',
                'Realized P/L',
                'Realized P/L %'
            ]);
            
            // Add transaction data
            foreach ($data as $transaction) {
                fputcsv($file, [
                    $transaction->transaction_date,
                    $transaction->ticker->symbol,
                    $transaction->ticker->company_name,
                    $transaction->shares,
                    number_format($transaction->price_per_share, 4),
                    number_format($transaction->total_amount, 2),
                    number_format($transaction->cost_basis, 2),
                    number_format($transaction->buy_charges, 2),
                    number_format($transaction->sell_charges, 2),
                    number_format($transaction->total_charges, 2),
                    number_format($transaction->realized_profit_loss, 2),
                    number_format($transaction->realized_profit_loss_percentage, 2) . '%'
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Calculate projected FIFO sell for what-if calculator
     */
    public function calculateFifoSell(Request $request)
    {
        $validated = $request->validate([
            'ticker_id' => 'required|integer|exists:tickers,id',
            'shares' => 'required|integer|min:1',
            'sell_price' => 'required|numeric|min:0.0001',
        ]);

        $result = $this->portfolioService->calculateProjectedFifoSell(
            $request->user(),
            $validated['ticker_id'],
            $validated['shares'],
            $validated['sell_price']
        );

        return response()->json($result);
    }
}
