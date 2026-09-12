<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    public function getPortfolioSummary(User $user): array
    {
        // Single query to get basic portfolio metrics
        $summary = DB::table('transactions')
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->where('transactions.user_id', $user->id)
            ->selectRaw("
                SUM(CASE WHEN transaction_type = 'buy' THEN total_amount WHEN transaction_type = 'sell' THEN -total_amount ELSE 0 END) as total_investment,
                SUM(CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) as total_shares,
                COUNT(*) as transaction_count
            ")
            ->first();

        // Count unique tickers with positive holdings (current portfolio)
        $uniqueTickers = DB::table('transactions')
            ->where('transactions.user_id', $user->id)
            ->selectRaw("
                ticker_id,
                SUM(CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) as net_shares
            ")
            ->groupBy('ticker_id')
            ->havingRaw("SUM(CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) > 0")
            ->count();

        // If no transactions, return empty summary
        if (!$summary || $summary->transaction_count == 0) {
            return [
                'total_investment' => 0,
                'current_value' => 0,
                'total_profit_loss' => 0,
                'total_profit_loss_percentage' => 0,
                'transaction_count' => 0,
                'unique_tickers' => 0,
            ];
        }

        // Calculate current value from holdings (only positive positions)
        $currentValue = DB::table('transactions')
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->where('transactions.user_id', $user->id)
            ->selectRaw("
                SUM(
                    (CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) * tickers.current_price
                ) as current_value
            ")
            ->groupBy('tickers.id')
            ->havingRaw("SUM(CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) > 0")
            ->get()
            ->sum('current_value');

        $totalProfitLoss = $currentValue - $summary->total_investment;
        $totalProfitLossPercentage = $summary->total_investment > 0
            ? round(($totalProfitLoss / $summary->total_investment) * 100, 2)
            : 0;

        return [
            'total_investment' => (float) $summary->total_investment,
            'current_value' => (float) $currentValue,
            'total_profit_loss' => (float) $totalProfitLoss,
            'total_profit_loss_percentage' => $totalProfitLossPercentage,
            'transaction_count' => (int) $summary->transaction_count,
            'unique_tickers' => (int) $uniqueTickers,
        ];
    }

    public function getTopPerformers(User $user, int $limit = 5): Collection
    {
        return Transaction::forUser($user)
            ->withCalculatedFields()
            ->buyTransactions()
            ->orderByDesc('profit_loss_percentage')
            ->limit($limit)
            ->get()
            ->map(function ($transaction) {
                // Add ticker relationship data for frontend compatibility
                $transaction->ticker = (object) [
                    'id' => $transaction->ticker_id,
                    'symbol' => $transaction->ticker_symbol,
                    'company_name' => $transaction->ticker_company_name,
                    'current_price' => $transaction->ticker_current_price,
                ];
                return $transaction;
            });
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
                DB::raw('SUM(CASE WHEN transaction_type = \'sell\' THEN -shares ELSE shares END) as total_shares'),
                DB::raw('SUM(CASE WHEN transaction_type = \'buy\' THEN total_amount WHEN transaction_type = \'sell\' THEN -total_amount ELSE 0 END) as total_investment'),
                'tickers.current_price'
            ])
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->where('transactions.user_id', $user->id)
            ->groupBy('tickers.id', 'tickers.symbol', 'tickers.company_name', 'tickers.sector', 'tickers.current_price')
            ->havingRaw('SUM(CASE WHEN transaction_type = \'sell\' THEN -shares ELSE shares END) > 0')
            ->get()
            ->map(function ($holding) {
                $totalShares = (float) $holding->total_shares;
                $totalInvestment = (float) $holding->total_investment;
                $currentPrice = (float) ($holding->current_price ?? 0);

                $currentValue = $totalShares * $currentPrice;
                $profitLoss = $currentValue - $totalInvestment;
                $avgPrice = $totalShares > 0 ? $totalInvestment / $totalShares : 0;

                return [
                    'ticker_id' => (int) $holding->ticker_id,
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

    public function getUserTransactionsWithCalculations(User $user): EloquentCollection
    {
        return Transaction::forUser($user)
            ->with('ticker')
            ->get();
    }

    /**
     * Get comprehensive stock details for a specific ticker using FIFO lot tracking
     */
    public function getStockDetails(User $user, int $tickerId): array
    {
        $stockSummary = DB::table('transactions')
            ->join('tickers', 'transactions.ticker_id', '=', 'tickers.id')
            ->where('transactions.user_id', $user->id)
            ->where('transactions.ticker_id', $tickerId)
            ->groupBy('tickers.id', 'tickers.symbol', 'tickers.company_name', 'tickers.sector', 'tickers.current_price')
            ->selectRaw("
                tickers.symbol,
                tickers.company_name,
                tickers.sector,
                tickers.current_price,
                SUM(CASE WHEN transaction_type = 'sell' THEN -shares ELSE shares END) as total_shares,
                SUM(CASE WHEN transaction_type = 'buy' THEN total_amount WHEN transaction_type = 'sell' THEN -total_amount ELSE 0 END) as net_investment,
                SUM(total_charges) as total_charges_paid,
                SUM(CASE WHEN transaction_type = 'sell' THEN total_amount ELSE 0 END) as total_sell_proceeds,
                SUM(CASE WHEN transaction_type = 'sell' THEN shares ELSE 0 END) as total_shares_sold,
                SUM(CASE WHEN transaction_type = 'buy' THEN shares * price_per_share ELSE 0 END) as total_buy_cost,
                SUM(CASE WHEN transaction_type = 'buy' THEN total_amount ELSE 0 END) as total_buy_cost_with_charges,
                SUM(CASE WHEN transaction_type = 'buy' THEN shares ELSE 0 END) as total_shares_bought,
                COUNT(*) as total_transactions,
                COUNT(CASE WHEN transaction_type = 'buy' THEN 1 END) as buy_transactions,
                COUNT(CASE WHEN transaction_type = 'sell' THEN 1 END) as sell_transactions,
                MIN(transaction_date) as first_transaction_date,
                MAX(transaction_date) as last_transaction_date
            ")
            ->first();

        if (!$stockSummary || $stockSummary->total_shares <= 0) {
            return [];
        }

        // FIFO lot tracking: chronological single-pass processing
        $allTransactions = Transaction::forUser($user)
            ->forTicker($tickerId)
            ->orderBy('transaction_date')
            ->orderBy('created_at')
            ->get();

        $buyQueue = [];
        $totalRealizedPL = 0;
        $totalCostBasisSold = 0;

        foreach ($allTransactions as $txn) {
            if ($txn->transaction_type === TransactionType::BUY) {
                $buyQueue[] = [
                    'transaction_id' => $txn->id,
                    'date' => $txn->transaction_date,
                    'shares' => $txn->shares,
                    'price_per_share' => (float) $txn->price_per_share,
                    'total_amount' => (float) $txn->total_amount,
                    'total_charges' => (float) $txn->total_charges,
                    'remaining_shares' => $txn->shares,
                ];
            } elseif ($txn->transaction_type === TransactionType::SPLIT) {
                $ratio = $txn->split_ratio_to / $txn->split_ratio_from;
                foreach ($buyQueue as &$lot) {
                    if ($lot['remaining_shares'] > 0) {
                        $lot['shares'] = (int) round($lot['shares'] * $ratio);
                        $lot['remaining_shares'] = (int) round($lot['remaining_shares'] * $ratio);
                        $lot['price_per_share'] /= $ratio;
                    }
                }
                unset($lot);
            } elseif ($txn->transaction_type === TransactionType::SELL) {
                $sharesToSell = $txn->shares;
                $sellProceeds = (float) $txn->total_amount;
                $costBasisForThisSell = 0;

                foreach ($buyQueue as &$buyLot) {
                    if ($sharesToSell <= 0) break;

                    $sharesFromThisLot = min($sharesToSell, $buyLot['remaining_shares']);
                    $costPerShareWithCharges = $buyLot['total_amount'] / $buyLot['shares'];
                    $costBasisForTheseShares = $sharesFromThisLot * $costPerShareWithCharges;

                    $costBasisForThisSell += $costBasisForTheseShares;
                    $buyLot['remaining_shares'] -= $sharesFromThisLot;
                    $sharesToSell -= $sharesFromThisLot;
                }
                unset($buyLot);

                $totalRealizedPL += ($sellProceeds - $costBasisForThisSell);
                $totalCostBasisSold += $costBasisForThisSell;
            }
        }

        // Remaining lots = current position cost basis (FIFO)
        $costBasisRemaining = 0;
        $costBasisRemainingGross = 0;
        foreach ($buyQueue as $lot) {
            if ($lot['remaining_shares'] > 0) {
                $costPerShareWithCharges = $lot['total_amount'] / $lot['shares'];
                $costPerShareGross = $lot['price_per_share'];
                $costBasisRemaining += $lot['remaining_shares'] * $costPerShareWithCharges;
                $costBasisRemainingGross += $lot['remaining_shares'] * $costPerShareGross;
            }
        }

        $totalShares = (int) $stockSummary->total_shares;
        $averageCostPerShareWithCharges = $totalShares > 0 ? $costBasisRemaining / $totalShares : 0;
        $averageCostPerShare = $totalShares > 0 ? $costBasisRemainingGross / $totalShares : 0;

        $netCashOutflow = (float) $stockSummary->net_investment;
        $currentMarketValue = $totalShares * (float) $stockSummary->current_price;

        $unrealizedPL = $currentMarketValue - $costBasisRemaining;
        $unrealizedPLPercentage = $costBasisRemaining > 0
            ? ($unrealizedPL / $costBasisRemaining) * 100
            : 0;

        $realizedPLPercentage = $totalCostBasisSold > 0
            ? ($totalRealizedPL / $totalCostBasisSold) * 100
            : 0;

        // Weighted average days held (based on buy transactions)
        $weightedDaysTotal = 0;
        $totalWeight = 0;

        foreach ($allTransactions as $transaction) {
            if ($transaction->transaction_type !== TransactionType::BUY) {
                continue;
            }
            $transactionDate = \Carbon\Carbon::parse($transaction->transaction_date);
            $daysHeld = abs($transactionDate->diffInDays(now()));
            $weight = (float) $transaction->total_amount;

            $weightedDaysTotal += $daysHeld * $weight;
            $totalWeight += $weight;
        }

        $averageDaysHeld = $totalWeight > 0 ? round($weightedDaysTotal / $totalWeight) : 0;

        return [
            'ticker_id' => $tickerId,
            'symbol' => $stockSummary->symbol,
            'company_name' => $stockSummary->company_name,
            'sector' => $stockSummary->sector,
            'current_price' => (float) $stockSummary->current_price,

            'total_shares' => $totalShares,
            'average_cost_per_share' => (float) round($averageCostPerShare, 4),
            'average_cost_per_share_with_charges' => (float) round($averageCostPerShareWithCharges, 4),
            'total_buy_cost' => (float) round((float) $stockSummary->total_buy_cost, 2),
            'total_buy_cost_with_charges' => (float) round((float) $stockSummary->total_buy_cost_with_charges, 2),
            'current_market_value' => (float) round($currentMarketValue, 2),
            'cost_basis_remaining' => (float) round($costBasisRemaining, 2),
            'net_cash_outflow' => (float) round($netCashOutflow, 2),

            'unrealized_profit_loss' => (float) round($unrealizedPL, 2),
            'unrealized_profit_loss_percentage' => (float) round($unrealizedPLPercentage, 2),
            'price_vs_average_cost' => (float) round((float) $stockSummary->current_price - $averageCostPerShare, 4),
            'price_vs_average_cost_with_charges' => (float) round((float) $stockSummary->current_price - $averageCostPerShareWithCharges, 4),

            'realized_profit_loss' => (float) round($totalRealizedPL, 2),
            'realized_profit_loss_percentage' => (float) round($realizedPLPercentage, 2),
            'cost_basis_sold' => (float) round($totalCostBasisSold, 2),

            'total_charges_paid' => (float) round((float) $stockSummary->total_charges_paid, 2),
            'total_transactions' => (int) $stockSummary->total_transactions,
            'buy_transactions' => (int) $stockSummary->buy_transactions,
            'sell_transactions' => (int) $stockSummary->sell_transactions,

            'total_shares_sold' => (int) $stockSummary->total_shares_sold,
            'total_sell_proceeds' => (float) round((float) $stockSummary->total_sell_proceeds, 2),

            'average_days_held' => $averageDaysHeld,
            'first_transaction_date' => $stockSummary->first_transaction_date,
            'last_transaction_date' => $stockSummary->last_transaction_date,
        ];
    }

    /**
     * Get transaction history for a specific stock
     * Returns paginated results for performance
     */
    public function getStockTransactionHistory(User $user, int $tickerId, int $perPage = 20): EloquentCollection
    {
        return Transaction::forUser($user)
            ->forTicker($tickerId)
            ->with('ticker:id,symbol,company_name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->limit($perPage)
            ->get();
    }

    /**
     * Get paginated transaction history for a specific stock
     */
    public function getPaginatedStockTransactionHistory(User $user, int $tickerId, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;
        
        return Transaction::forUser($user)
            ->forTicker($tickerId)
            ->with('ticker:id,symbol,company_name,current_price')
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Get paginated portfolio breakdown for pie chart
     */
    public function getPaginatedPortfolioBreakdown(User $user, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 10;
        $search = $filters['search'] ?? null;

        $query = Transaction::forUser($user)
            ->with('ticker')
            ->withCalculatedFields()
            ->buyTransactions()
            ->orderByDesc('current_amount');

        // Apply search filter
        if ($search) {
            $query->whereHas('ticker', function ($q) use ($search) {
                $q->where('symbol', 'like', '%' . $search . '%')
                  ->orWhere('company_name', 'like', '%' . $search . '%');
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get realized profit/loss summary for all sell transactions
     */
    public function getRealizedProfitLossSummary(User $user): array
    {
        // Get all transactions grouped by ticker
        $tickerTransactions = Transaction::forUser($user)
            ->with('ticker:id,symbol,company_name,sector')
            ->orderBy('transaction_date')
            ->orderBy('created_at')
            ->get()
            ->groupBy('ticker_id');
            
        $summary = [
            'total_realized_profit_loss' => 0,
            'total_sell_proceeds' => 0,
            'total_cost_basis' => 0,
            'total_realized_profit_loss_percentage' => 0,
            'total_sell_transactions' => 0,
            'total_charges' => 0,
            'total_buy_charges' => 0,
            'total_sell_charges' => 0,
            'by_ticker' => []
        ];
        
        foreach ($tickerTransactions as $tickerId => $transactions) {
            $tickerSummary = $this->calculateRealizedProfitLossForTicker($transactions);
            
            if ($tickerSummary['sell_transactions'] > 0) {
                $summary['by_ticker'][] = $tickerSummary;
                $summary['total_realized_profit_loss'] += $tickerSummary['realized_profit_loss'];
                $summary['total_sell_proceeds'] += $tickerSummary['sell_proceeds'];
                $summary['total_cost_basis'] += $tickerSummary['cost_basis'];
                $summary['total_sell_transactions'] += $tickerSummary['sell_transactions'];
                $summary['total_charges'] += $tickerSummary['total_charges'];
                $summary['total_buy_charges'] += $tickerSummary['buy_charges'] ?? 0;
                $summary['total_sell_charges'] += $tickerSummary['sell_charges'] ?? 0;
            }
        }
        
        // Calculate overall percentage
        $summary['total_realized_profit_loss_percentage'] = $summary['total_cost_basis'] > 0
            ? round(($summary['total_realized_profit_loss'] / $summary['total_cost_basis']) * 100, 2)
            : 0;
            
        return $summary;
    }
    
    /**
     * Get paginated realized profit/loss data
     */
    public function getPaginatedRealizedProfitLoss(User $user, array $filters = []): array
    {
        $perPage = $filters['per_page'] ?? 10;
        $page = $filters['page'] ?? 1;
        $search = $filters['search'] ?? null;
        $sortBy = $filters['sort_by'] ?? 'transaction_date';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        
        // Get all sell transactions
        $query = Transaction::forUser($user)
            ->with('ticker:id,symbol,company_name,sector')
            ->where('transaction_type', TransactionType::SELL);
            
        // Apply search filter if provided
        if ($search) {
            $query->whereHas('ticker', function ($q) use ($search) {
                $q->where('symbol', 'like', '%' . $search . '%')
                  ->orWhere('company_name', 'like', '%' . $search . '%');
            });
        }
        
        // Apply sorting
        if ($sortBy === 'realized_profit_loss' || $sortBy === 'realized_profit_loss_percentage') {
            // These are calculated fields, so we need to sort after fetching
            $sellTransactions = $query->get();
            
            // Calculate realized P/L for each transaction using FIFO
            $sellTransactions = $this->calculateRealizedProfitLossForTransactions($sellTransactions);
            
            // Sort by the requested field
            if ($sortDirection === 'desc') {
                $sellTransactions = $sellTransactions->sortByDesc($sortBy);
            } else {
                $sellTransactions = $sellTransactions->sortBy($sortBy);
            }
            
            // Manual pagination
            $total = $sellTransactions->count();
            $sellTransactions = $sellTransactions->forPage($page, $perPage);
            
            return [
                'data' => $sellTransactions->values()->all(),
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => ceil($total / $perPage)
                ]
            ];
        } else {
            // For other fields, we can use database sorting
            $sellTransactions = $query
                ->orderBy($sortBy, $sortDirection)
                ->paginate($perPage);
                
            // Calculate realized P/L for each transaction
            $sellTransactionsWithPL = $this->calculateRealizedProfitLossForTransactions($sellTransactions->items());
            
            return [
                'data' => $sellTransactionsWithPL->values()->all(),
                'meta' => [
                    'current_page' => $sellTransactions->currentPage(),
                    'per_page' => $sellTransactions->perPage(),
                    'total' => $sellTransactions->total(),
                    'last_page' => $sellTransactions->lastPage()
                ]
            ];
        }
    }
    
    /**
     * Calculate realized profit/loss for transactions of a single ticker
     */
    private function calculateRealizedProfitLossForTicker($transactions): array
    {
        $sorted = $transactions->sortBy('transaction_date')->values();

        $hasSells = $sorted->contains(fn ($t) => $t->transaction_type === TransactionType::SELL);

        if (!$hasSells) {
            return [
                'ticker_id' => $transactions->first()->ticker_id,
                'symbol' => $transactions->first()->ticker->symbol,
                'company_name' => $transactions->first()->ticker->company_name,
                'sector' => $transactions->first()->ticker->sector,
                'realized_profit_loss' => 0,
                'realized_profit_loss_percentage' => 0,
                'sell_proceeds' => 0,
                'cost_basis' => 0,
                'sell_transactions' => 0,
                'shares_sold' => 0,
                'total_charges' => 0
            ];
        }
        
        $buyQueue = [];
        $totalRealizedPL = 0;
        $totalCostBasis = 0;
        $totalSellProceeds = 0;
        $totalSharesSold = 0;
        $totalCharges = 0;
        $totalBuyCharges = 0;
        $totalSellCharges = 0;
        $sellCount = 0;
        
        foreach ($sorted as $txn) {
            if ($txn->transaction_type === TransactionType::BUY) {
                $buyQueue[] = [
                    'transaction_id' => $txn->id,
                    'date' => $txn->transaction_date,
                    'shares' => $txn->shares,
                    'price_per_share' => $txn->price_per_share,
                    'total_amount' => $txn->total_amount,
                    'total_charges' => $txn->total_charges,
                    'remaining_shares' => $txn->shares
                ];
            } elseif ($txn->transaction_type === TransactionType::SPLIT) {
                $ratio = $txn->split_ratio_to / $txn->split_ratio_from;
                foreach ($buyQueue as &$lot) {
                    if ($lot['remaining_shares'] > 0) {
                        $lot['shares'] = (int) round($lot['shares'] * $ratio);
                        $lot['remaining_shares'] = (int) round($lot['remaining_shares'] * $ratio);
                        $lot['price_per_share'] /= $ratio;
                    }
                }
                unset($lot);
            } elseif ($txn->transaction_type === TransactionType::SELL) {
                $sharesToSell = $txn->shares;
                $sellProceeds = $txn->total_amount;
                $sellCharges = $txn->total_charges;
                $costBasisForThisSell = 0;
                $buyChargesForThisSell = 0;
                
                while ($sharesToSell > 0 && !empty($buyQueue)) {
                    $oldestBuy = &$buyQueue[0];
                    
                    $sharesFromThisBuy = min($sharesToSell, $oldestBuy['remaining_shares']);
                    
                    $shareProportion = $sharesFromThisBuy / $oldestBuy['shares'];
                    $costBasisPerShare = $oldestBuy['total_amount'] / $oldestBuy['shares'];
                    $costBasisForTheseShares = $sharesFromThisBuy * $costBasisPerShare;
                    
                    $chargesForTheseShares = $oldestBuy['total_charges'] * $shareProportion;
                    $buyChargesForThisSell += $chargesForTheseShares;
                    
                    $costBasisForThisSell += $costBasisForTheseShares;
                    
                    $oldestBuy['remaining_shares'] -= $sharesFromThisBuy;
                    
                    if ($oldestBuy['remaining_shares'] <= 0) {
                        array_shift($buyQueue);
                    }
                    
                    $sharesToSell -= $sharesFromThisBuy;
                }
                
                $realizedPL = $sellProceeds - $costBasisForThisSell;
                
                $totalRealizedPL += $realizedPL;
                $totalCostBasis += $costBasisForThisSell;
                $totalSellProceeds += $sellProceeds;
                $totalSharesSold += $txn->shares;
                $totalCharges += $buyChargesForThisSell + $sellCharges;
                $totalBuyCharges += $buyChargesForThisSell;
                $totalSellCharges += $sellCharges;
                $sellCount++;
            }
        }
        
        $realizedPLPercentage = $totalCostBasis > 0
            ? round(($totalRealizedPL / $totalCostBasis) * 100, 2)
            : 0;
            
        return [
            'ticker_id' => $transactions->first()->ticker_id,
            'symbol' => $transactions->first()->ticker->symbol,
            'company_name' => $transactions->first()->ticker->company_name,
            'sector' => $transactions->first()->ticker->sector,
            'realized_profit_loss' => round($totalRealizedPL, 2),
            'realized_profit_loss_percentage' => $realizedPLPercentage,
            'sell_proceeds' => round($totalSellProceeds, 2),
            'cost_basis' => round($totalCostBasis, 2),
            'sell_transactions' => $sellCount,
            'shares_sold' => $totalSharesSold,
            'total_charges' => round($totalCharges, 2),
            'buy_charges' => round($totalBuyCharges, 2),
            'sell_charges' => round($totalSellCharges, 2)
        ];
    }
    
    /**
     * Calculate realized profit/loss for sell transactions
     */
    private function calculateRealizedProfitLossForTransactions($sellTransactions): Collection
    {
        $sellsByTicker = collect($sellTransactions)->groupBy('ticker_id');
        $result = collect();
        
        foreach ($sellsByTicker as $tickerId => $tickerSells) {
            $maxSellDate = $tickerSells->max('transaction_date');
            $userId = $tickerSells->first()->user_id;

            $allTransactions = Transaction::where('ticker_id', $tickerId)
                ->where('user_id', $userId)
                ->where('transaction_date', '<=', $maxSellDate)
                ->whereIn('transaction_type', [TransactionType::BUY, TransactionType::SELL, TransactionType::SPLIT])
                ->orderBy('transaction_date')
                ->orderBy('created_at')
                ->get();
                
            $buyQueue = [];
            $sellResults = [];

            foreach ($allTransactions as $txn) {
                if ($txn->transaction_type === TransactionType::BUY) {
                    $buyQueue[] = [
                        'transaction_id' => $txn->id,
                        'date' => $txn->transaction_date,
                        'shares' => $txn->shares,
                        'price_per_share' => $txn->price_per_share,
                        'total_amount' => $txn->total_amount,
                        'total_charges' => $txn->total_charges,
                        'remaining_shares' => $txn->shares
                    ];
                } elseif ($txn->transaction_type === TransactionType::SPLIT) {
                    $ratio = $txn->split_ratio_to / $txn->split_ratio_from;
                    foreach ($buyQueue as &$lot) {
                        if ($lot['remaining_shares'] > 0) {
                            $lot['shares'] = (int) round($lot['shares'] * $ratio);
                            $lot['remaining_shares'] = (int) round($lot['remaining_shares'] * $ratio);
                            $lot['price_per_share'] /= $ratio;
                        }
                    }
                    unset($lot);
                } elseif ($txn->transaction_type === TransactionType::SELL) {
                    $sharesToSell = $txn->shares;
                    $sellProceeds = $txn->total_amount;
                    $sellCharges = $txn->total_charges;
                    $costBasisForThisSell = 0;
                    $buyChargesForThisSell = 0;
                    $buyTransactionsUsed = [];
                    
                    while ($sharesToSell > 0 && !empty($buyQueue)) {
                        $oldestBuy = &$buyQueue[0];
                        
                        $sharesFromThisBuy = min($sharesToSell, $oldestBuy['remaining_shares']);
                        
                        $shareProportion = $sharesFromThisBuy / $oldestBuy['shares'];
                        $costBasisPerShare = $oldestBuy['total_amount'] / $oldestBuy['shares'];
                        $costBasisForTheseShares = $sharesFromThisBuy * $costBasisPerShare;
                        
                        $chargesForTheseShares = $oldestBuy['total_charges'] * $shareProportion;
                        $buyChargesForThisSell += $chargesForTheseShares;
                        
                        $costBasisForThisSell += $costBasisForTheseShares;
                        
                        $buyTransactionsUsed[] = [
                            'transaction_id' => $oldestBuy['transaction_id'],
                            'date' => $oldestBuy['date'],
                            'shares_used' => $sharesFromThisBuy,
                            'cost_basis' => $costBasisForTheseShares,
                            'charges' => $chargesForTheseShares
                        ];
                        
                        $oldestBuy['remaining_shares'] -= $sharesFromThisBuy;
                        
                        if ($oldestBuy['remaining_shares'] <= 0) {
                            array_shift($buyQueue);
                        }
                        
                        $sharesToSell -= $sharesFromThisBuy;
                    }
                    
                    $sellResults[$txn->id] = [
                        'cost_basis' => $costBasisForThisSell,
                        'buy_charges' => $buyChargesForThisSell,
                        'buy_transactions_used' => $buyTransactionsUsed,
                    ];
                }
            }

            foreach ($tickerSells as $sell) {
                $data = $sellResults[$sell->id] ?? ['cost_basis' => 0, 'buy_charges' => 0, 'buy_transactions_used' => []];
                $sellCharges = $sell->total_charges;
                $realizedPL = $sell->total_amount - $data['cost_basis'];
                $realizedPLPercentage = $data['cost_basis'] > 0
                    ? round(($realizedPL / $data['cost_basis']) * 100, 2)
                    : 0;
                
                $sell->realized_profit_loss = round($realizedPL, 2);
                $sell->realized_profit_loss_percentage = $realizedPLPercentage;
                $sell->cost_basis = round($data['cost_basis'], 2);
                $sell->buy_transactions_used = $data['buy_transactions_used'];
                $sell->buy_charges = round($data['buy_charges'], 2);
                $sell->sell_charges = round($sellCharges, 2);
                $sell->total_charges = round($data['buy_charges'] + $sellCharges, 2);
                
                $result->push($sell);
            }
        }
        
        return $result;
    }

    /**
     * Calculate projected realized P/L for a hypothetical sell using FIFO
     * 
     * @param User $user
     * @param int $tickerId
     * @param int $sharesToSell
     * @param float $sellPrice
     * @return array
     */
    public function calculateProjectedFifoSell(User $user, int $tickerId, int $sharesToSell, float $sellPrice): array
    {
        $allTransactions = Transaction::forUser($user)
            ->forTicker($tickerId)
            ->orderBy('transaction_date')
            ->orderBy('created_at')
            ->get();

        $buyQueue = [];

        foreach ($allTransactions as $txn) {
            if ($txn->transaction_type === TransactionType::BUY) {
                $buyQueue[] = [
                    'transaction_id' => $txn->id,
                    'date' => $txn->transaction_date,
                    'shares' => $txn->shares,
                    'price_per_share' => (float) $txn->price_per_share,
                    'total_amount' => (float) $txn->total_amount,
                    'total_charges' => (float) $txn->total_charges,
                    'remaining_shares' => $txn->shares
                ];
            } elseif ($txn->transaction_type === TransactionType::SPLIT) {
                $ratio = $txn->split_ratio_to / $txn->split_ratio_from;
                foreach ($buyQueue as &$lot) {
                    if ($lot['remaining_shares'] > 0) {
                        $lot['shares'] = (int) round($lot['shares'] * $ratio);
                        $lot['remaining_shares'] = (int) round($lot['remaining_shares'] * $ratio);
                        $lot['price_per_share'] /= $ratio;
                    }
                }
                unset($lot);
            } elseif ($txn->transaction_type === TransactionType::SELL) {
                $sharesToProcess = $txn->shares;
                foreach ($buyQueue as &$buyLot) {
                    if ($sharesToProcess <= 0) break;
                    $sharesFromThisLot = min($sharesToProcess, $buyLot['remaining_shares']);
                    $buyLot['remaining_shares'] -= $sharesFromThisLot;
                    $sharesToProcess -= $sharesFromThisLot;
                }
                unset($buyLot);
            }
        }

        $buyQueue = array_filter($buyQueue, fn($lot) => $lot['remaining_shares'] > 0);
        $buyQueue = array_values($buyQueue);

        // Calculate available shares
        $availableShares = array_sum(array_column($buyQueue, 'remaining_shares'));
        
        if ($availableShares <= 0) {
            return [
                'success' => false,
                'error' => 'No shares available to sell',
                'available_shares' => 0
            ];
        }

        // Limit shares to sell to available shares
        $actualSharesToSell = min($sharesToSell, $availableShares);

        // Calculate gross proceeds and sell charges
        $grossProceeds = $actualSharesToSell * $sellPrice;
        
        // Calculate sell charges using DSE rates
        $sellCharges = $this->calculateDseCharges($grossProceeds);
        $netProceeds = $grossProceeds - $sellCharges;

        // Process hypothetical sell using FIFO
        $remainingSharesToSell = $actualSharesToSell;
        $costBasis = 0;
        $buyChargesAllocated = 0;
        $lotsUsed = [];

        foreach ($buyQueue as $buyLot) {
            if ($remainingSharesToSell <= 0) break;

            $sharesFromThisLot = min($remainingSharesToSell, $buyLot['remaining_shares']);
            
            // Calculate proportional cost basis
            $shareProportion = $sharesFromThisLot / $buyLot['shares'];
            $costBasisPerShare = $buyLot['total_amount'] / $buyLot['shares'];
            $costBasisForTheseShares = $sharesFromThisLot * $costBasisPerShare;
            
            // Calculate proportional buy charges
            $chargesForTheseShares = $buyLot['total_charges'] * $shareProportion;
            
            $costBasis += $costBasisForTheseShares;
            $buyChargesAllocated += $chargesForTheseShares;
            
            $lotsUsed[] = [
                'transaction_id' => $buyLot['transaction_id'],
                'date' => $buyLot['date'],
                'shares_used' => $sharesFromThisLot,
                'price_per_share' => $buyLot['price_per_share'],
                'cost_basis' => round($costBasisForTheseShares, 2),
                'charges_allocated' => round($chargesForTheseShares, 2)
            ];
            
            $remainingSharesToSell -= $sharesFromThisLot;
        }

        // Calculate realized P/L
        $totalCostBasis = $costBasis + $buyChargesAllocated;
        $realizedProfitLoss = $netProceeds - $totalCostBasis;
        $realizedProfitLossPercentage = $totalCostBasis > 0 
            ? ($realizedProfitLoss / $totalCostBasis) * 100 
            : 0;

        // Calculate remaining position
        $remainingShares = $availableShares - $actualSharesToSell;

        return [
            'success' => true,
            'method' => 'FIFO',
            'shares_to_sell' => $actualSharesToSell,
            'sell_price' => round($sellPrice, 4),
            'gross_proceeds' => round($grossProceeds, 2),
            'sell_charges' => round($sellCharges, 2),
            'net_proceeds' => round($netProceeds, 2),
            'cost_basis' => round($costBasis, 2),
            'buy_charges_allocated' => round($buyChargesAllocated, 2),
            'total_cost_basis' => round($totalCostBasis, 2),
            'realized_profit_loss' => round($realizedProfitLoss, 2),
            'realized_profit_loss_percentage' => round($realizedProfitLossPercentage, 2),
            'is_profit' => $realizedProfitLoss >= 0,
            'remaining_shares' => $remainingShares,
            'available_shares' => $availableShares,
            'lots_used' => $lotsUsed
        ];
    }

    /**
     * Calculate DSE charges for a transaction amount
     */
    private function calculateDseCharges(float $grossAmount): float
    {
        if ($grossAmount <= 0) {
            return 0;
        }

        // Calculate tiered brokerage
        $remaining = $grossAmount;
        
        // First tier: 0 - 10,000,000 at 1.70%
        $firstTierAmount = min($remaining, 10000000);
        $brokerage = $firstTierAmount * 0.017;
        $remaining -= $firstTierAmount;
        
        // Second tier: 10,000,001 - 50,000,000 at 1.50%
        if ($remaining > 0) {
            $secondTierAmount = min($remaining, 40000000);
            $brokerage += $secondTierAmount * 0.015;
            $remaining -= $secondTierAmount;
        }
        
        // Third tier: Over 50,000,000 at 0.80%
        if ($remaining > 0) {
            $brokerage += $remaining * 0.008;
        }

        // VAT on brokerage (16%)
        $vat = $brokerage * 0.16;

        // Fixed percentage levies
        $dseLevy = $grossAmount * 0.0017;      // 0.17%
        $csdrLevy = $grossAmount * 0.0007;     // 0.07%
        $fidelityLevy = $grossAmount * 0.0002; // 0.02%
        $cmsaLevy = $grossAmount * 0.0014;     // 0.14%

        return $brokerage + $vat + $dseLevy + $csdrLevy + $fidelityLevy + $cmsaLevy;
    }
}
