<?php

use App\Http\Controllers\DashboardController;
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
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
