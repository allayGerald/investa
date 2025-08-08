<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $transactions = Auth::user()->transactions()
            ->with('ticker')
            ->orderBy('transaction_date', 'desc')
            ->get();

        return response()->json($transactions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ticker_id' => 'required|exists:tickers,id',
            'transaction_date' => 'required|date',
            'shares_bought' => 'required|integer|min:1',
            'price_per_share' => 'required|numeric|min:0',
            'total_amount_paid' => 'required|numeric|min:0',
            'total_charges' => 'required|numeric|min:0',
        ]);

        $transaction = Auth::user()->transactions()->create($validated);
        $transaction->load('ticker');

        return response()->json($transaction, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $transaction = Auth::user()->transactions()
            ->with('ticker')
            ->findOrFail($id);

        return response()->json($transaction);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $transaction = Auth::user()->transactions()->findOrFail($id);

        $validated = $request->validate([
            'ticker_id' => 'required|exists:tickers,id',
            'transaction_date' => 'required|date',
            'shares_bought' => 'required|integer|min:1',
            'price_per_share' => 'required|numeric|min:0',
            'total_amount_paid' => 'required|numeric|min:0',
            'total_charges' => 'required|numeric|min:0',
        ]);

        $transaction->update($validated);
        $transaction->load('ticker');

        return response()->json($transaction);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $transaction = Auth::user()->transactions()->findOrFail($id);
        $transaction->delete();

        return response()->json(['message' => 'Transaction deleted successfully']);
    }
}
