<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Get portfolio summary for the authenticated user
     */
    public function summary()
    {
        $user = Auth::user();
        $transactions = $user->transactions()->with('ticker')->get();

        // Calculate portfolio summary
        $totalInvestment = $transactions->sum('total_amount');
        $currentValue = $transactions->sum(fn($t) => $t->current_amount);
        $totalProfitLoss = $currentValue - $totalInvestment;
        $totalProfitLossPercentage = $totalInvestment > 0 
            ? round(($totalProfitLoss / $totalInvestment) * 100, 2)
            : 0;

        // Get transaction count and unique tickers
        $transactionCount = $transactions->count();
        $uniqueTickers = $transactions->pluck('ticker.symbol')->unique()->count();

        // Get top performers (by profit/loss percentage)
        $topPerformers = $transactions
            ->sortByDesc(fn($t) => $t->profit_loss_percentage)
            ->take(5)
            ->values();

        // Get recent transactions
        $recentTransactions = $transactions
            ->sortByDesc('transaction_date')
            ->take(5)
            ->values();

        return response()->json([
            'summary' => [
                'total_investment' => $totalInvestment,
                'current_value' => $currentValue,
                'total_profit_loss' => $totalProfitLoss,
                'total_profit_loss_percentage' => $totalProfitLossPercentage,
                'transaction_count' => $transactionCount,
                'unique_tickers' => $uniqueTickers,
            ],
            'top_performers' => $topPerformers,
            'recent_transactions' => $recentTransactions,
        ]);
    }
}
