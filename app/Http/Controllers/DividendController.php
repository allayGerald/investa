<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDividendRequest;
use App\Http\Requests\UpdateDividendRequest;
use App\Models\Dividend;
use App\Models\Ticker;
use App\Services\DividendService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DividendController extends Controller
{
    public function __construct(
        private DividendService $dividendService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $summary = $this->dividendService->getDividendSummary($user);
        $filters = $request->only(['ticker_id', 'dividend_type', 'year', 'search', 'per_page']);
        $dividends = $this->dividendService->getPaginatedDividends($user, $filters);

        $tickers = Ticker::whereHas('transactions', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->orderBy('symbol')->get(['id', 'symbol', 'company_name']);

        return Inertia::render('Dividends/Index', [
            'dividends' => $dividends,
            'summary' => $summary,
            'tickers' => $tickers,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $user = Auth::user();
        $tickers = Ticker::whereHas('transactions', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->orderBy('symbol')->get(['id', 'symbol', 'company_name']);

        return Inertia::render('Dividends/Create', [
            'tickers' => $tickers,
        ]);
    }

    public function store(StoreDividendRequest $request)
    {
        $user = Auth::user();

        try {
            $dividend = $this->dividendService->createDividend($user, $request->validated());
            return redirect()->route('dividends.index')->with('success', 'Dividend record created successfully.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Dividend $dividend)
    {
        $this->authorize('view', $dividend);
        $dividend->load(['ticker', 'reinvestmentTransaction']);

        return Inertia::render('Dividends/Show', [
            'dividend' => $dividend,
        ]);
    }

    public function edit(Dividend $dividend)
    {
//        $this->authorize('update', $dividend);
        $user = Auth::user();

        $tickers = Ticker::whereHas('transactions', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->orderBy('symbol')->get(['id', 'symbol', 'company_name']);

        return Inertia::render('Dividends/Edit', [
            'dividend' => $dividend,
            'tickers' => $tickers,
        ]);
    }

    public function update(UpdateDividendRequest $request, Dividend $dividend)
    {
        $this->dividendService->updateDividend($dividend, $request->validated());
        return redirect()->route('dividends.index')->with('success', 'Dividend record updated successfully.');
    }

    public function destroy(Dividend $dividend)
    {
        $userId = $dividend->user_id;
        $dividend->delete();
        \Cache::forget("dividend_summary_user_{$userId}");

        return redirect()->route('dividends.index')->with('success', 'Dividend record deleted successfully.');
    }

    public function getYieldInfo(Request $request, Ticker $ticker)
    {
        $user = Auth::user();
        $yieldInfo = $this->dividendService->getTickerDividendMetrics($user, $ticker->id);
        return response()->json($yieldInfo);
    }

    public function apiSummary()
    {
        $user = Auth::user();
        $summary = $this->dividendService->getDividendSummary($user);
        return response()->json($summary);
    }

    public function apiIndex(Request $request)
    {
        $user = Auth::user();
        $filters = $request->only(['ticker_id', 'dividend_type', 'year', 'search', 'per_page']);
        $dividends = $this->dividendService->getPaginatedDividends($user, $filters);
        return response()->json($dividends);
    }
}
