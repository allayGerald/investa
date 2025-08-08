<?php

namespace App\Http\Controllers;

use App\Services\PortfolioService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(
        private PortfolioService $portfolioService
    ) {}

    public function index()
    {
        $user = Auth::user();
        
        return Inertia::render('dashboard', [
            'summary' => $this->portfolioService->getPortfolioSummary($user),
            'top_performers' => $this->portfolioService->getTopPerformers($user),
            'recent_transactions' => $this->portfolioService->getRecentTransactions($user),
            'holdings_by_ticker' => $this->portfolioService->getHoldingsByTicker($user)->toArray(),
        ]);
    }
}
