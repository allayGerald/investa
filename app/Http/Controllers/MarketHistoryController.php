<?php

namespace App\Http\Controllers;

use App\Models\Ticker;
use App\Services\Analysis\TickerAnalysisService;
use App\Services\HistoricalPriceService;
use App\Services\MarketSummaryService;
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
        private readonly MarketSummaryService $marketSummaryService,
    ) {}

    private const EMPTY_HISTORY = ['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 30, 'total' => 0]];

    private const PERIODS = ['1w', '1m', '3m', '6m', '1y', 'all'];

    /**
     * Unified market page: summary landing (no ticker) or per-stock tabs.
     */
    public function index(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'ticker' => ['nullable', 'integer', 'exists:tickers,id'],
            'tab' => ['nullable', 'in:history,analysis'],
            'period' => ['nullable', 'in:1d,1w,1m,3m,6m,1y,all'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        // ── Summary landing (no ticker selected) ──────────────────────
        if (! isset($validated['ticker'])) {
            $period = $validated['period'] ?? '1d';

            return Inertia::render('Market/Index', [
                'view' => 'summary',
                'summary' => $this->marketSummaryService->getSummary($period),
                'summaryPeriod' => $period,
                // Provide empty defaults so the frontend types are satisfied
                'ticker' => null,
                'tab' => 'analysis',
                'history' => self::EMPTY_HISTORY,
                'chartSeries' => [],
                'assessment' => ['available' => false, 'obs_count' => 0],
                'historyPeriod' => '6m',
            ]);
        }

        // ── Per-stock view ────────────────────────────────────────────
        $tab = $validated['tab'] ?? 'analysis';
        $ticker = Ticker::findOrFail($validated['ticker']);

        $historyPeriod = $validated['period'] ?? '6m';
        [$from, $to] = $this->resolvePeriod($historyPeriod);
        $page = (int) ($validated['page'] ?? 1);

        $history = $tab === 'history'
            ? $this->historicalPriceService->getHistoryPaginated($ticker, $from, $to, $page)
            : self::EMPTY_HISTORY;
        $chartSeries = $tab === 'history'
            ? $this->historicalPriceService->getChartSeries($ticker, $from, $to)
            : [];
        $assessment = $tab === 'analysis'
            ? $this->analysisService->analyze($ticker)
            : ['available' => false, 'obs_count' => 0];

        return Inertia::render('Market/Index', [
            'view' => 'ticker',
            'ticker' => [
                'id' => $ticker->id,
                'symbol' => $ticker->symbol,
                'company_name' => $ticker->company_name,
                'sector' => $ticker->sector,
            ],
            'tab' => $tab,
            'history' => $history,
            'chartSeries' => $chartSeries,
            'assessment' => $assessment,
            'historyPeriod' => $historyPeriod,
            // Summary not needed in ticker view
            'summary' => null,
            'summaryPeriod' => '1d',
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
    private function resolvePeriod(string $period): array
    {
        $to = Carbon::now()->endOfDay();

        $from = match ($period) {
            '1w' => $to->copy()->subWeek(),
            '1m' => $to->copy()->subMonth(),
            '3m' => $to->copy()->subMonths(3),
            '6m' => $to->copy()->subMonths(6),
            '1y' => $to->copy()->subYear(),
            'all' => Carbon::create(2000, 1, 1),
            default => $to->copy()->subMonths(6),
        };

        return [$from->startOfDay(), $to];
    }

    /**
     * Legacy resolveRange for the JSON API endpoint.
     *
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
