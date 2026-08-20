<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Services\TickerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private TransactionService $transactionService,
        private TickerService $tickerService
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['per_page', 'ticker', 'date_from', 'date_to']);
        
        // Validate per_page parameter
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
            if (!in_array($filters['per_page'], [5, 10, 15, 25, 50])) {
                $filters['per_page'] = 15; // Default fallback
            }
        }

        $transactions = $this->transactionService->getUserTransactions(Auth::user(), $filters);
        
        // Calculate broker balance summary
        $brokerBalanceSummary = $this->transactionService->getBrokerBalanceSummary(Auth::user());

        return Inertia::render('Transactions/Index', [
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
            'filters' => $filters,
            'tickers' => $this->tickerService->getAllTickers()->map(fn($ticker) => [
                'value' => $ticker->symbol,
                'label' => $ticker->symbol . ' - ' . $ticker->company_name,
            ]),
            'brokerBalanceSummary' => $brokerBalanceSummary,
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
            'transaction' => [
                'id' => $transaction->id,
                'ticker_id' => $transaction->ticker_id,
                'transaction_type' => $transaction->transaction_type->value,
                'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
                'shares' => $transaction->shares,
                'price_per_share' => (float) $transaction->price_per_share,
                'total_amount' => (float) $transaction->total_amount,
                'total_charges' => (float) $transaction->total_charges,
                'split_ratio_from' => $transaction->split_ratio_from,
                'split_ratio_to' => $transaction->split_ratio_to,
                'funded_amount' => $transaction->funded_amount ? (float) $transaction->funded_amount : null,
                'control_number' => $transaction->control_number,
                'bank_reference' => $transaction->bank_reference,
            ],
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
