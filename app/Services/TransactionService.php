<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TransactionService
{
    public function getUserTransactions(User $user, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? 15;
        $tickerFilter = $filters['ticker'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $query = Transaction::forUser($user)
            ->with('ticker')
            ->orderByDate();

        // Apply ticker filter
        if ($tickerFilter) {
            $query->whereHas('ticker', function ($q) use ($tickerFilter) {
                $q->where('symbol', 'like', '%' . $tickerFilter . '%')
                  ->orWhere('company_name', 'like', '%' . $tickerFilter . '%');
            });
        }

        // Apply date range filter
        if ($dateFrom) {
            $query->where('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->where('transaction_date', '<=', $dateTo);
        }

        return $query->paginate($perPage);
    }

    public function createTransaction(User $user, array $data): Transaction
    {
        return $user->transactions()->create($data);
    }

    public function updateTransaction(Transaction $transaction, array $data): bool
    {
        return $transaction->update($data);
    }

    public function deleteTransaction(Transaction $transaction): bool
    {
        return $transaction->delete();
    }

    /**
     * Get broker balance summary for transactions with funding differences
     */
    public function getBrokerBalanceSummary(User $user): array
    {
        $transactionsWithFunding = Transaction::forUser($user)
            ->whereNotNull('funded_amount')
            ->get();

        $totalFunded = $transactionsWithFunding->sum('funded_amount');
        $totalCost = $transactionsWithFunding->sum('total_amount');
        $totalBalance = $totalFunded - $totalCost;
        $transactionCount = $transactionsWithFunding->count();

        return [
            'total_funded' => (float) $totalFunded,
            'total_cost' => (float) $totalCost,
            'total_balance' => (float) $totalBalance,
            'transaction_count' => $transactionCount,
            'has_balances' => $transactionCount > 0,
        ];
    }
}
