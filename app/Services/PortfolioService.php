<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    public function getPortfolioSummary(User $user): array
    {
        $transactions = $this->getUserTransactionsWithCalculations($user);

        if ($transactions->isEmpty()) {
            return $this->getEmptyPortfolioSummary();
        }
      // Calculate net investment (buy amounts - sell proceeds)
        $buyInvestment = $transactions->where('transaction_type', 'buy')->sum('total_amount');
        $sellProceeds = $transactions->where('transaction_type', 'sell')->sum('total_amount');
        $totalInvestment = $buyInvestment - $sellProceeds;

        // Calculate current value of holdings (only for current positions)
        $holdings = $this->getHoldingsByTicker($user);
        $currentValue = $holdings->sum('current_value');

        $totalProfitLoss = $currentValue - $totalInvestment;

        return [
            'total_investment' => $totalInvestment,
            'current_value' => $currentValue,
            'total_profit_loss' => $totalProfitLoss,
            'total_profit_loss_percentage' => $totalInvestment > 0 ? round(($totalProfitLoss / $totalInvestment) * 100, 2) : 0,
            'transaction_count' => $transactions->count(),
            'unique_tickers' => $holdings->count(),
        ];
    }

    public function getTopPerformers(User $user, int $limit = 5): Collection
    {
        return Transaction::forUser($user)
            ->with('ticker')
            ->topPerformers($limit)
            ->get();
    }

    public function getRecentTransactions(User $user, int $limit = 5): Collection
    {
        return Transaction::forUser($user)
            ->with('ticker')
            ->orderByDate()
            ->limit($limit)
            ->get();
    }

    public function getHoldingsByTicker(User $user): Collection
    {
        $holdings = Transaction::query()
            ->select([
                'tickers.symbol as ticker_symbol',
                'tickers.company_name',
                'tickers.sector',
                'tickers.id as ticker_id',
                DB::raw('SUM(CASE WHEN transaction_type = \'buy\' THEN shares ELSE -shares END) as total_shares'),
                DB::raw('SUM(CASE WHEN transaction_type = \'buy\' THEN total_amount ELSE -total_amount END) as total_investment'),
                'tickers.current_price'
            ])
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->where('transactions.user_id', $user->id)
            ->groupBy('tickers.id', 'tickers.symbol', 'tickers.company_name', 'tickers.sector', 'tickers.current_price')
            ->havingRaw('SUM(CASE WHEN transaction_type = \'buy\' THEN shares ELSE -shares END) > 0')
            ->get()
            ->map(function ($holding) {
                $totalShares = (float) $holding->total_shares;
                $totalInvestment = (float) $holding->total_investment;
                $currentPrice = (float) ($holding->current_price ?? 0);
                
                $currentValue = $totalShares * $currentPrice;
                $profitLoss = $currentValue - $totalInvestment;
                $avgPrice = $totalShares > 0 ? $totalInvestment / $totalShares : 0;

                return [
                    'ticker_symbol' => $holding->ticker_symbol,
                    'company_name' => $holding->company_name,
                    'sector' => $holding->sector,
                    'total_shares' => $totalShares,
                    'average_price' => round($avgPrice, 2),
                    'current_price' => $currentPrice,
                    'total_investment' => $totalInvestment,
                    'current_value' => $currentValue,
                    'profit_loss' => $profitLoss,
                    'profit_loss_percentage' => $totalInvestment > 0 ? round(($profitLoss / $totalInvestment) * 100, 2) : 0,
                ];
            });

        if ($holdings->isEmpty()) {
            return collect();
        }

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
            ->with('ticker')
            ->get();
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
