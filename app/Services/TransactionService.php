<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TransactionService
{
    public function getUserTransactions(User $user): Collection
    {
        return Transaction::forUser($user)
            ->withTickerAndPrice()
            ->orderByDate()
            ->get();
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
}
