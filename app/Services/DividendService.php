<?php

namespace App\Services;

use App\Enums\DividendType;
use App\Enums\TransactionType;
use App\Models\Dividend;
use App\Models\User;
use App\Models\Ticker;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class DividendService
{
    public function getDividendSummary(User $user): array
    {
        $cacheKey = "dividend_summary_user_{$user->id}";
        
        return Cache::remember($cacheKey, 300, function () use ($user) {
            $summary = DB::table('dividends')
                ->where('user_id', $user->id)
                ->selectRaw('
                    COUNT(*) as total_dividend_payments,
                    SUM(total_amount) as total_dividends_received,
                    SUM(COALESCE(net_amount, total_amount - COALESCE(tax_withheld, 0))) as total_net_dividends,
                    SUM(CASE WHEN dividend_type = "regular" THEN total_amount ELSE 0 END) as regular_dividends,
                    SUM(CASE WHEN dividend_type = "special" THEN total_amount ELSE 0 END) as special_dividends,
                    SUM(CASE WHEN is_reinvested = 1 THEN total_amount ELSE 0 END) as reinvested_dividends,
                    COUNT(DISTINCT ticker_id) as dividend_paying_stocks,
                    AVG(amount_per_share) as avg_dividend_per_share,
                    MAX(ex_dividend_date) as last_dividend_date,
                    MIN(ex_dividend_date) as first_dividend_date
                ')
                ->first();

            $currentYearDividends = $this->getCurrentYearDividends($user);
            $monthlyDividends = $this->getMonthlyDividendTrend($user);
            $topDividendStocks = $this->getTopDividendPayingStocks($user);

            return [
                'total_dividend_payments' => $summary->total_dividend_payments ?? 0,
                'total_dividends_received' => $summary->total_dividends_received ?? 0,
                'total_net_dividends' => $summary->total_net_dividends ?? 0,
                'regular_dividends' => $summary->regular_dividends ?? 0,
                'special_dividends' => $summary->special_dividends ?? 0,
                'reinvested_dividends' => $summary->reinvested_dividends ?? 0,
                'dividend_paying_stocks' => $summary->dividend_paying_stocks ?? 0,
                'avg_dividend_per_share' => $summary->avg_dividend_per_share ?? 0,
                'last_dividend_date' => $summary->last_dividend_date,
                'first_dividend_date' => $summary->first_dividend_date,
                'current_year_dividends' => $currentYearDividends,
                'monthly_trend' => $monthlyDividends,
                'top_dividend_stocks' => $topDividendStocks,
                'estimated_annual_yield' => $this->calculateEstimatedAnnualYield($user),
            ];
        });
    }

    public function calculateWapAtDate(int $userId, int $tickerId, string $date): array
    {
        $result = DB::selectOne("
            WITH buy_transactions AS (
                SELECT 
                    id,
                    shares,
                    price_per_share,
                    shares * price_per_share as cost,
                    transaction_date,
                    SUM(shares) OVER (ORDER BY transaction_date, id) as cumulative_shares
                FROM transactions
                WHERE user_id = ?
                  AND ticker_id = ?
                  AND transaction_type = 'buy'
                  AND transaction_date <= ?
                ORDER BY transaction_date, id
            ),
            sell_transactions AS (
                SELECT 
                    COALESCE(SUM(shares), 0) as total_sold
                FROM transactions
                WHERE user_id = ?
                  AND ticker_id = ?
                  AND transaction_type = 'sell'
                  AND transaction_date <= ?
            ),
            remaining_calculation AS (
                SELECT 
                    b.id,
                    b.shares,
                    b.price_per_share,
                    b.cost,
                    b.cumulative_shares,
                    s.total_sold,
                    CASE 
                        WHEN b.cumulative_shares <= s.total_sold THEN 0
                        WHEN b.cumulative_shares - b.shares >= s.total_sold THEN b.shares
                        ELSE b.cumulative_shares - s.total_sold
                    END as remaining_shares
                FROM buy_transactions b
                CROSS JOIN sell_transactions s
            )
            SELECT 
                COALESCE(SUM(remaining_shares), 0) as eligible_shares,
                COALESCE(SUM(remaining_shares * price_per_share), 0) as total_cost_basis,
                CASE 
                    WHEN SUM(remaining_shares) > 0 
                    THEN SUM(remaining_shares * price_per_share) / SUM(remaining_shares)
                    ELSE 0 
                END as wap
            FROM remaining_calculation
            WHERE remaining_shares > 0
        ", [$userId, $tickerId, $date, $userId, $tickerId, $date]);

        return [
            'wap' => (float) ($result->wap ?? 0),
            'eligible_shares' => (int) ($result->eligible_shares ?? 0),
            'total_cost_basis' => (float) ($result->total_cost_basis ?? 0),
        ];
    }

    public function getTickerDividendMetrics(User $user, int $tickerId): array
    {
        $ttmData = DB::table('dividends')
            ->where('user_id', $user->id)
            ->where('ticker_id', $tickerId)
            ->where('ex_dividend_date', '>=', now()->subYear())
            ->selectRaw('
                SUM(amount_per_share) as ttm_dividends_per_share,
                SUM(total_amount) as ttm_total_dividends_gross,
                SUM(COALESCE(net_amount, total_amount - COALESCE(tax_withheld, 0))) as ttm_total_dividends_net,
                COUNT(*) as ttm_payment_count,
                AVG(yield_on_cost_gross) as avg_yield_on_cost_gross,
                AVG(yield_on_cost_net) as avg_yield_on_cost_net
            ')
            ->first();

        $ticker = Ticker::find($tickerId);
        $currentPrice = $ticker?->current_price ?? 0;
        $ttmDividendsPerShare = (float) ($ttmData->ttm_dividends_per_share ?? 0);

        $currentYieldGross = $currentPrice > 0 
            ? ($ttmDividendsPerShare / $currentPrice) * 100 
            : 0;

        $taxRate = 0.05;
        $currentYieldNet = $currentYieldGross * (1 - $taxRate);

        $paymentCount = (int) ($ttmData->ttm_payment_count ?? 0);
        $estimatedFrequency = $this->estimatePaymentFrequency($paymentCount);
        
        $lastDividend = Dividend::forUser($user)
            ->forTicker($tickerId)
            ->orderByDate()
            ->first();
        
        $forwardDividendPerShare = $lastDividend 
            ? (float) $lastDividend->amount_per_share * $estimatedFrequency 
            : 0;
        
        $forwardYieldGross = $currentPrice > 0 
            ? ($forwardDividendPerShare / $currentPrice) * 100 
            : 0;
        $forwardYieldNet = $forwardYieldGross * (1 - $taxRate);

        return [
            'ttm_dividends_per_share' => round($ttmDividendsPerShare, 4),
            'ttm_total_dividends_gross' => round((float) ($ttmData->ttm_total_dividends_gross ?? 0), 2),
            'ttm_total_dividends_net' => round((float) ($ttmData->ttm_total_dividends_net ?? 0), 2),
            'ttm_payment_count' => $paymentCount,
            'current_yield_gross' => round($currentYieldGross, 2),
            'current_yield_net' => round($currentYieldNet, 2),
            'avg_yield_on_cost_gross' => round((float) ($ttmData->avg_yield_on_cost_gross ?? 0), 2),
            'avg_yield_on_cost_net' => round((float) ($ttmData->avg_yield_on_cost_net ?? 0), 2),
            'forward_dividend_per_share' => round($forwardDividendPerShare, 4),
            'forward_yield_gross' => round($forwardYieldGross, 2),
            'forward_yield_net' => round($forwardYieldNet, 2),
            'estimated_frequency' => $estimatedFrequency,
            'has_dividend_history' => $paymentCount > 0,
        ];
    }

    public function getRecentDividendsForTicker(User $user, int $tickerId, int $limit = 5): Collection
    {
        return Dividend::forUser($user)
            ->forTicker($tickerId)
            ->orderByDate()
            ->limit($limit)
            ->get();
    }

    /**
     * Get all-time dividend totals for a specific ticker
     */
    public function getAllTimeDividendTotals(User $user, int $tickerId): array
    {
        $totals = DB::table('dividends')
            ->where('user_id', $user->id)
            ->where('ticker_id', $tickerId)
            ->selectRaw('
                COALESCE(SUM(total_amount), 0) as total_gross,
                COALESCE(SUM(COALESCE(net_amount, total_amount - COALESCE(tax_withheld, 0))), 0) as total_net,
                COUNT(*) as payment_count
            ')
            ->first();

        return [
            'total_gross' => (float) ($totals->total_gross ?? 0),
            'total_net' => (float) ($totals->total_net ?? 0),
            'payment_count' => (int) ($totals->payment_count ?? 0),
        ];
    }

    private function estimatePaymentFrequency(int $ttmPaymentCount): int
    {
        return match (true) {
            $ttmPaymentCount >= 4 => 4,
            $ttmPaymentCount >= 2 => 2,
            default => 1,
        };
    }

    public function getPaginatedDividends(User $user, array $filters = []): array
    {
        $query = Dividend::forUser($user)
            ->withTickerInfo()
            ->orderByDate();

        if (!empty($filters['ticker_id'])) {
            $query->forTicker($filters['ticker_id']);
        }

        if (!empty($filters['dividend_type'])) {
            $query->byType(DividendType::from($filters['dividend_type']));
        }

        if (!empty($filters['year'])) {
            $query->whereYear('ex_dividend_date', $filters['year']);
        }

        if (!empty($filters['search'])) {
            $query->whereHas('ticker', function ($q) use ($filters) {
                $q->where('symbol', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('company_name', 'like', '%' . $filters['search'] . '%');
            });
        }

        $perPage = $filters['per_page'] ?? 15;
        $dividends = $query->paginate($perPage);

        return [
            'data' => $dividends->items(),
            'meta' => [
                'current_page' => $dividends->currentPage(),
                'last_page' => $dividends->lastPage(),
                'per_page' => $dividends->perPage(),
                'total' => $dividends->total(),
            ]
        ];
    }

    public function createDividend(User $user, array $data): Dividend
    {
        $wapData = $this->calculateWapAtDate(
            $user->id,
            $data['ticker_id'],
            $data['ex_dividend_date']
        );

        if ($wapData['eligible_shares'] <= 0) {
            throw new \InvalidArgumentException('No shares held on ex-dividend date');
        }

        $sharesHeld = $data['shares_held'] ?? $wapData['eligible_shares'];
        $amountPerShare = (float) $data['amount_per_share'];
        $totalAmount = $data['total_amount'] ?? $amountPerShare * $sharesHeld;
        $taxWithheld = $data['tax_withheld'] ?? $totalAmount * 0.05;
        $netAmount = $data['net_amount'] ?? $totalAmount - $taxWithheld;

        $yieldOnCostGross = $wapData['wap'] > 0 
            ? ($amountPerShare / $wapData['wap']) * 100 
            : 0;
        
        $netAmountPerShare = $amountPerShare * 0.95;
        $yieldOnCostNet = $wapData['wap'] > 0 
            ? ($netAmountPerShare / $wapData['wap']) * 100 
            : 0;

        $dividend = Dividend::create([
            'user_id' => $user->id,
            'ticker_id' => $data['ticker_id'],
            'ex_dividend_date' => $data['ex_dividend_date'],
            'record_date' => $data['record_date'] ?? null,
            'payment_date' => $data['payment_date'] ?? null,
            'amount_per_share' => $amountPerShare,
            'shares_held' => $sharesHeld,
            'total_amount' => $totalAmount,
            'dividend_type' => $data['dividend_type'] ?? 'regular',
            'tax_withheld' => $taxWithheld,
            'net_amount' => $netAmount,
            'wap_at_ex_date' => $wapData['wap'],
            'yield_on_cost_gross' => round($yieldOnCostGross, 4),
            'yield_on_cost_net' => round($yieldOnCostNet, 4),
            'notes' => $data['notes'] ?? null,
            'is_reinvested' => $data['is_reinvested'] ?? false,
            'reinvestment_transaction_id' => $data['reinvestment_transaction_id'] ?? null,
        ]);

        Cache::forget("dividend_summary_user_{$user->id}");

        return $dividend;
    }

    public function updateDividend(Dividend $dividend, array $data): Dividend
    {
        $wapData = $this->calculateWapAtDate(
            $dividend->user_id,
            $data['ticker_id'] ?? $dividend->ticker_id,
            $data['ex_dividend_date'] ?? $dividend->ex_dividend_date->format('Y-m-d')
        );

        $amountPerShare = (float) ($data['amount_per_share'] ?? $dividend->amount_per_share);
        $totalAmount = $data['total_amount'] ?? $dividend->total_amount;
        $taxWithheld = $data['tax_withheld'] ?? $totalAmount * 0.05;
        $netAmount = $data['net_amount'] ?? $totalAmount - $taxWithheld;

        $yieldOnCostGross = $wapData['wap'] > 0 
            ? ($amountPerShare / $wapData['wap']) * 100 
            : 0;
        
        $netAmountPerShare = $amountPerShare * 0.95;
        $yieldOnCostNet = $wapData['wap'] > 0 
            ? ($netAmountPerShare / $wapData['wap']) * 100 
            : 0;

        $dividend->update(array_merge($data, [
            'tax_withheld' => $taxWithheld,
            'net_amount' => $netAmount,
            'wap_at_ex_date' => $wapData['wap'],
            'yield_on_cost_gross' => round($yieldOnCostGross, 4),
            'yield_on_cost_net' => round($yieldOnCostNet, 4),
        ]));

        Cache::forget("dividend_summary_user_{$dividend->user_id}");

        return $dividend->fresh();
    }

    private function getCurrentYearDividends(User $user): float
    {
        return Dividend::forUser($user)
            ->whereYear('ex_dividend_date', now()->year)
            ->sum('total_amount');
    }

    private function getMonthlyDividendTrend(User $user): Collection
    {
        $dividends = Dividend::forUser($user)
            ->where('ex_dividend_date', '>=', now()->subYear())
            ->get(['ex_dividend_date', 'total_amount']);

        return $dividends->groupBy(function ($dividend) {
            $date = Carbon::parse($dividend->ex_dividend_date);
            return $date->year . '-' . str_pad($date->month, 2, '0', STR_PAD_LEFT);
        })->map(function ($monthDividends, $yearMonth) {
            [$year, $month] = explode('-', $yearMonth);
            return [
                'year' => (int) $year,
                'month' => (int) $month,
                'total_dividends' => $monthDividends->sum('total_amount'),
                'dividend_count' => $monthDividends->count(),
            ];
        })->sortBy(function ($item) {
            return $item['year'] * 100 + $item['month'];
        })->values();
    }

    private function getTopDividendPayingStocks(User $user, int $limit = 5): Collection
    {
        return Dividend::forUser($user)
            ->join('tickers', 'dividends.ticker_id', '=', 'tickers.id')
            ->selectRaw('
                tickers.id,
                tickers.symbol,
                tickers.company_name,
                SUM(dividends.total_amount) as total_dividends,
                COUNT(dividends.id) as dividend_count,
                AVG(dividends.amount_per_share) as avg_dividend_per_share,
                MAX(dividends.ex_dividend_date) as last_dividend_date
            ')
            ->groupBy('tickers.id', 'tickers.symbol', 'tickers.company_name')
            ->orderByDesc('total_dividends')
            ->limit($limit)
            ->get();
    }

    private function calculateEstimatedAnnualYield(User $user): float
    {
        $portfolioService = app(PortfolioService::class);
        $portfolioValue = $portfolioService->getPortfolioSummary($user)['current_value'] ?? 0;
        
        if ($portfolioValue <= 0) {
            return 0;
        }

        $last12MonthsDividends = Dividend::forUser($user)
            ->where('ex_dividend_date', '>=', now()->subYear())
            ->sum('total_amount');

        return ($last12MonthsDividends / $portfolioValue) * 100;
    }

}
