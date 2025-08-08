<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

class PortfolioService
{
    public function getPortfolioSummary(User $user): array
    {
        $transactions = $this->getUserTransactionsWithCalculations($user);

        if ($transactions->isEmpty()) {
            return $this->getEmptyPortfolioSummary();
        }

        return [
            'total_investment' => $transactions->sum('total_amount_paid'),
            'current_value' => $transactions->sum('current_amount'),
            'total_profit_loss' => $transactions->sum('profit_loss'),
            'total_profit_loss_percentage' => $this->calculateTotalProfitLossPercentage($transactions),
            'transaction_count' => $transactions->count(),
            'unique_tickers' => $transactions->pluck('ticker.symbol')->unique()->count(),
        ];
    }

    public function getTopPerformers(User $user, int $limit = 5): Collection
    {
        return Transaction::forUser($user)
            ->withTickerAndPrice()
            ->topPerformers($limit)
            ->get();
    }

    public function getRecentTransactions(User $user, int $limit = 5): Collection
    {
        return Transaction::forUser($user)
            ->withTickerAndPrice()
            ->orderByDate()
            ->limit($limit)
            ->get();
    }

    public function getHoldingsByTicker(User $user): Collection
    {
        $transactions = $this->getUserTransactionsWithCalculations($user);
        
        if ($transactions->isEmpty()) {
            return collect();
        }

        // Group transactions by ticker and calculate aggregated values
        $holdings = $transactions->groupBy('ticker.symbol')->map(function ($tickerTransactions) {
            $ticker = $tickerTransactions->first()->ticker;
            $totalShares = $tickerTransactions->sum('shares_bought');
            $totalInvestment = $tickerTransactions->sum('total_amount_paid');
            $currentValue = $tickerTransactions->sum('current_amount');
            $profitLoss = $tickerTransactions->sum('profit_loss');
            $avgPrice = $totalShares > 0 ? $totalInvestment / $totalShares : 0;
            $currentPrice = $ticker->current_price;
            
            return [
                'ticker_symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
                'sector' => $ticker->sector,
                'total_shares' => $totalShares,
                'average_price' => round($avgPrice, 2),
                'current_price' => $currentPrice,
                'total_investment' => $totalInvestment,
                'current_value' => $currentValue,
                'profit_loss' => $profitLoss,
                'profit_loss_percentage' => $totalInvestment > 0 ? round(($profitLoss / $totalInvestment) * 100, 2) : 0,
            ];
        })->values();

        // Calculate portfolio weights
        $totalPortfolioValue = $holdings->sum('current_value');
        
        return $holdings->map(function ($holding) use ($totalPortfolioValue) {
            $holding['portfolio_weight'] = $totalPortfolioValue > 0 
                ? round(($holding['current_value'] / $totalPortfolioValue) * 100, 2) 
                : 0;
            return $holding;
        })->sortByDesc('current_value')->values();
    }

    public function getUserTransactionsWithCalculations(User $user): Collection
    {
        return Transaction::forUser($user)
            ->withTickerAndPrice()
            ->get();
    }

    private function calculateTotalProfitLossPercentage(Collection $transactions): float
    {
        $totalInvestment = $transactions->sum('total_amount_paid');
        $totalProfitLoss = $transactions->sum('profit_loss');

        return $totalInvestment > 0 
            ? round(($totalProfitLoss / $totalInvestment) * 100, 2)
            : 0;
    }

    private function getEmptyPortfolioSummary(): array
    {
        return [
            'total_investment' => 0,
            'current_value' => 0,
            'total_profit_loss' => 0,
            'total_profit_loss_percentage' => 0,
            'transaction_count' => 0,
            'unique_tickers' => 0,
        ];
    }
}
