<?php

namespace App\Services;

use App\Models\TickerDailyPrice;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MarketSummaryService
{
    private const CACHE_TTL = 300; // 5 minutes
    private const LIMIT = 10;

    /**
     * @param  string  $period  One of: 1d, 1w, 1m, 3m, 6m, 1y
     * @return array{gainers: list<array>, losers: list<array>, most_active: list<array>, period: string, as_of: string|null}
     */
    public function getSummary(string $period = '1d'): array
    {
        return Cache::remember("market_summary_{$period}", self::CACHE_TTL, function () use ($period) {
            return $this->buildSummary($period);
        });
    }

    private function buildSummary(string $period): array
    {
        $latestDate = TickerDailyPrice::max('trading_date');

        if (! $latestDate) {
            return ['gainers' => [], 'losers' => [], 'most_active' => [], 'period' => $period, 'as_of' => null];
        }

        $latestDate = Carbon::parse($latestDate);
        $fromDate = $this->resolveFromDate($period, $latestDate);

        if ($period === '1d') {
            return $this->buildDailySummary($latestDate);
        }

        return $this->buildRangeSummary($fromDate, $latestDate, $period);
    }

    private function buildDailySummary(Carbon $latestDate): array
    {
        // Find the previous trading date (most recent date before latest)
        $previousDate = TickerDailyPrice::query()
            ->where('trading_date', '<', $latestDate->format('Y-m-d'))
            ->max('trading_date');

        $rows = TickerDailyPrice::query()
            ->join('tickers', 'tickers.id', '=', 'ticker_daily_prices.ticker_id')
            ->where('trading_date', $latestDate->format('Y-m-d'))
            ->whereNotNull('closing_price')
            ->get(['tickers.id as ticker_id', 'tickers.symbol', 'tickers.company_name',
                'ticker_daily_prices.closing_price', 'ticker_daily_prices.previous_close', 'ticker_daily_prices.volume']);

        // Build a map of previous day's closing prices for fallback
        $prevCloseMap = [];
        if ($previousDate) {
            $prevCloseMap = TickerDailyPrice::query()
                ->where('trading_date', $previousDate)
                ->whereNotNull('closing_price')
                ->pluck('closing_price', 'ticker_id')
                ->mapWithKeys(fn ($price, $id) => [$id => (float) $price])
                ->all();
        }

        $mapped = $rows->map(function ($r) use ($prevCloseMap) {
            // Use previous_close if available, otherwise look up from prior trading day
            $prevClose = $r->previous_close !== null && (float) $r->previous_close > 0
                ? (float) $r->previous_close
                : ($prevCloseMap[$r->ticker_id] ?? null);

            if ($prevClose === null || $prevClose <= 0) {
                return null;
            }

            return (object) [
                'ticker_id' => $r->ticker_id,
                'symbol' => $r->symbol,
                'company_name' => $r->company_name,
                'close' => (float) $r->closing_price,
                'change_pct' => round((((float) $r->closing_price - $prevClose) / $prevClose) * 100, 2),
                'volume' => (int) $r->volume,
            ];
        })->filter()->values()->all();

        return $this->rankRows($mapped, '1d', $latestDate);
    }

    private function buildRangeSummary(Carbon $fromDate, Carbon $latestDate, string $period): array
    {
        $from = $fromDate->format('Y-m-d');
        $to = $latestDate->format('Y-m-d');

        // Get all prices in range, grouped by ticker
        $pricesByTicker = TickerDailyPrice::query()
            ->join('tickers', 'tickers.id', '=', 'ticker_daily_prices.ticker_id')
            ->whereBetween('trading_date', [$from, $to])
            ->whereNotNull('closing_price')
            ->orderBy('trading_date')
            ->get(['tickers.id as ticker_id', 'tickers.symbol', 'tickers.company_name',
                'ticker_daily_prices.closing_price', 'ticker_daily_prices.volume', 'ticker_daily_prices.trading_date'])
            ->groupBy('ticker_id');

        $mapped = $pricesByTicker->map(function (Collection $prices) {
            $earliest = $prices->first();
            $latest = $prices->last();
            $earliestClose = (float) $earliest->closing_price;
            $latestClose = (float) $latest->closing_price;
            $totalVolume = $prices->sum('volume');

            if ($earliestClose <= 0) {
                return null;
            }

            return (object) [
                'ticker_id' => $earliest->ticker_id,
                'symbol' => $earliest->symbol,
                'company_name' => $earliest->company_name,
                'close' => $latestClose,
                'change_pct' => round((($latestClose - $earliestClose) / $earliestClose) * 100, 2),
                'volume' => (int) $totalVolume,
            ];
        })->filter()->values()->all();

        return $this->rankRows($mapped, $period, $latestDate);
    }

    /**
     * @param  list<object>  $rows
     * @return array{gainers: list<array>, losers: list<array>, most_active: list<array>, period: string, as_of: string|null}
     */
    private function rankRows(array $rows, string $period, Carbon $asOf): array
    {
        $mapped = array_map(fn ($r) => [
            'ticker_id' => (int) $r->ticker_id,
            'symbol' => $r->symbol,
            'company_name' => $r->company_name,
            'close' => $r->close !== null ? (float) $r->close : null,
            'change_pct' => $r->change_pct !== null ? (float) $r->change_pct : null,
            'volume' => (int) $r->volume,
        ], $rows);

        // Gainers: positive change_pct, desc
        $gainers = array_values(array_filter($mapped, fn ($r) => $r['change_pct'] !== null && $r['change_pct'] > 0));
        usort($gainers, fn ($a, $b) => $b['change_pct'] <=> $a['change_pct']);
        $gainers = array_slice($gainers, 0, self::LIMIT);

        // Losers: negative change_pct, asc (most negative first)
        $losers = array_values(array_filter($mapped, fn ($r) => $r['change_pct'] !== null && $r['change_pct'] < 0));
        usort($losers, fn ($a, $b) => $a['change_pct'] <=> $b['change_pct']);
        $losers = array_slice($losers, 0, self::LIMIT);

        // Most active: by volume desc
        $active = $mapped;
        usort($active, fn ($a, $b) => $b['volume'] <=> $a['volume']);
        $active = array_slice($active, 0, self::LIMIT);

        return [
            'gainers' => $gainers,
            'losers' => $losers,
            'most_active' => $active,
            'period' => $period,
            'as_of' => $asOf->format('Y-m-d'),
        ];
    }

    private function resolveFromDate(string $period, Carbon $latestDate): Carbon
    {
        return match ($period) {
            '1d' => $latestDate->copy(),
            '1w' => $latestDate->copy()->subWeek(),
            '1m' => $latestDate->copy()->subMonth(),
            '3m' => $latestDate->copy()->subMonths(3),
            '6m' => $latestDate->copy()->subMonths(6),
            '1y' => $latestDate->copy()->subYear(),
            default => $latestDate->copy()->subDay(),
        };
    }
}
