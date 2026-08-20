<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DividendController;
use App\Http\Controllers\MarketHistoryController;
use App\Http\Controllers\RealizedProfitLossController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TickerController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Transactions
    Route::resource('transactions', TransactionController::class);
    
    // Tickers
    Route::get('tickers', [TickerController::class, 'index'])->name('tickers.index');
    Route::put('tickers/{ticker}/price', [TickerController::class, 'updatePrice'])->name('tickers.updatePrice');
    Route::post('tickers/bulk-update-prices', [TickerController::class, 'bulkUpdatePrices'])->name('tickers.bulkUpdatePrices');
    
    // Stock Details
    Route::get('stocks/{ticker}', [StockController::class, 'show'])->name('stocks.show');
    Route::get('stocks/{ticker}/transactions', [StockController::class, 'transactionsPage'])->name('stocks.transactions');

    // Market (unified page with ticker selector + tabs)
    Route::get('market', [MarketHistoryController::class, 'index'])->name('market.index');

    // Legacy per-ticker routes (redirect to unified page for UI, keep for deep links)
    Route::get('stocks/{ticker}/history', fn (\App\Models\Ticker $ticker, \Illuminate\Http\Request $r) => redirect()->route('market.index', array_filter(['ticker' => $ticker->id, 'tab' => 'history', 'from' => $r->from, 'to' => $r->to])))->name('stocks.history');
    Route::get('stocks/{ticker}/analysis', fn (\App\Models\Ticker $ticker) => redirect()->route('market.index', ['ticker' => $ticker->id, 'tab' => 'analysis']))->name('stocks.analysis');
    Route::get('api/tickers/{ticker}/history', [MarketHistoryController::class, 'history'])->name('api.tickers.history');
    
    // Realized Profit/Loss
    Route::get('realized-profit-loss', [RealizedProfitLossController::class, 'index'])->name('realized-profit-loss.index');
    Route::get('api/realized-profit-loss', [RealizedProfitLossController::class, 'apiIndex'])->name('api.realized-profit-loss.index');
    Route::post('api/realized-profit-loss/calculate-fifo', [RealizedProfitLossController::class, 'calculateFifoSell'])->name('api.realized-profit-loss.calculate-fifo');
    
    // Dividends
    Route::resource('dividends', DividendController::class);
    Route::get('api/dividends', [DividendController::class, 'apiIndex'])->name('api.dividends.index');
    Route::get('api/dividends/summary', [DividendController::class, 'apiSummary'])->name('api.dividends.summary');
    Route::get('api/tickers/{ticker}/yield', [DividendController::class, 'getYieldInfo'])->name('api.tickers.yield');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
