<?php

namespace App\Http\Controllers;

use App\Models\Ticker;
use App\Services\Analysis\TickerAnalysisService;
use App\Services\HistoricalPriceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MarketHistoryController extends Controller
{
    public function __construct(
        private readonly HistoricalPriceService $historicalPriceService,
        private readonly TickerAnalysisService $analysisService,
    ) {}

    /**
     * Unified market page with ticker selector and tabs.
     */
    public function index(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'ticker' => ['nullable', 'integer', 'exists:tickers,id'],
            'tab' => ['nullable', 'in:history,analysis'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $tab = $validated['tab'] ?? 'analysis';
        $ticker = isset($validated['ticker'])
            ? Ticker::findOrFail($validated['ticker'])
            : Ticker::orderBy('symbol')->first();

        if (! $ticker) {
            return Inertia::render('Market/Index', [
                'ticker' => null,
                'tab' => $tab,
                'history' => [],
                'assessment' => ['available' => false, 'obs_count' => 0],
                'range' => ['from' => now()->subMonths(6)->format('Y-m-d'), 'to' => now()->format('Y-m-d')],
            ]);
        }

        [$from, $to] = $this->resolveRange($request);
        $history = $tab === 'history'
            ? $this->historicalPriceService->getHistory($ticker, $from, $to)->values()->all()
            : [];
        $assessment = $tab === 'analysis'
            ? $this->analysisService->analyze($ticker)
            : ['available' => false, 'obs_count' => 0];

        return Inertia::render('Market/Index', [
            'ticker' => [
                'id' => $ticker->id,
                'symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
                'sector' => $ticker->sector,
            ],
            'tab' => $tab,
            'history' => $history,
            'assessment' => $assessment,
            'range' => [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Historical price movements page for a ticker (not gated by ownership).
     */
    public function show(Request $request, Ticker $ticker): InertiaResponse
    {
        [$from, $to] = $this->resolveRange($request);

        $history = $this->historicalPriceService->getHistory($ticker, $from, $to);

        return Inertia::render('Market/History', [
            'ticker' => [
                'id' => $ticker->id,
                'symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
                'sector' => $ticker->sector,
            ],
            'history' => $history->values()->all(),
            'range' => [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Decision-support analysis tab for a ticker.
     */
    public function analysis(Request $request, Ticker $ticker): InertiaResponse
    {
        return Inertia::render('Market/Analysis', [
            'ticker' => [
                'id' => $ticker->id,
                'symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
                'sector' => $ticker->sector,
            ],
            'assessment' => $this->analysisService->analyze($ticker),
        ]);
    }

    /**
     * JSON history for charts/tables.
     */
    public function history(Request $request, Ticker $ticker): JsonResponse
    {
        [$from, $to] = $this->resolveRange($request);

        return response()->json([
            'ticker' => [
                'id' => $ticker->id,
                'symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
            ],
            'range' => [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ],
            'history' => $this->historicalPriceService->getHistory($ticker, $from, $to)->values()->all(),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : Carbon::now();
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])
            : $to->copy()->subMonths(6);

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
