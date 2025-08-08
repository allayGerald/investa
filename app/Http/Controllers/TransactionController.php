<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Services\TickerService;
use App\Services\TransactionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private TransactionService $transactionService,
        private TickerService $tickerService
    ) {}

    public function index()
    {
        $transactions = $this->transactionService->getUserTransactions(Auth::user());

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
        ]);
    }

    public function create()
    {
        $tickers = $this->tickerService->getAllTickers();

        return Inertia::render('Transactions/Create', [
            'tickers' => $tickers,
        ]);
    }

    public function store(StoreTransactionRequest $request)
    {
        $this->transactionService->createTransaction(Auth::user(), $request->validated());

        return redirect()->route('transactions.index')
            ->with('success', 'Transaction created successfully.');
    }

    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);
        
        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction->load('ticker'),
        ]);
    }

    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);
        
        $tickers = $this->tickerService->getAllTickers();

        return Inertia::render('Transactions/Edit', [
            'transaction' => $transaction,
            'tickers' => $tickers,
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        $this->transactionService->updateTransaction($transaction, $request->validated());

        return redirect()->route('transactions.index')
            ->with('success', 'Transaction updated successfully.');
    }

    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);
        
        $this->transactionService->deleteTransaction($transaction);

        return redirect()->route('transactions.index')
            ->with('success', 'Transaction deleted successfully.');
    }
}
