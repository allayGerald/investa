<?php

namespace App\Services;

use App\Models\Ticker;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Reads historical daily market data for a ticker and derives lightweight
 * sentiment/activity indicators on the fly. No derived values are persisted.
 */
class HistoricalPriceService
{
    /**
     * Number of prior days used for the rolling average volume baseline.
     */
    private const ABNORMAL_VOLUME_WINDOW = 20;

    /**
     * Get a ticker's daily history for a date range with derived indicators,
     * ordered ascending by trading date.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getHistory(Ticker $ticker, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        $rows = $ticker->dailyPrices()
            ->when($from, fn ($q) => $q->whereDate('trading_date', '>=', $from->format('Y-m-d')))
            ->when($to, fn ($q) => $q->whereDate('trading_date', '<=', $to->format('Y-m-d')))
            ->orderBy('trading_date')
            ->get();

        $volumeWindow = [];
        $previous = null;

        return $rows->map(function ($row) use (&$previous, &$volumeWindow): array {
            $close = $row->closing_price !== null ? (float) $row->closing_price : null;
            $volume = $row->volume !== null ? (int) $row->volume : null;
            $bids = $row->outstanding_bids;
            $offers = $row->outstanding_offers;

            $prevClose = $previous?->closing_price !== null ? (float) $previous->closing_price : null;
            $prevVolume = $previous?->volume !== null ? (int) $previous->volume : null;

            $priceChange = ($close !== null && $prevClose !== null) ? round($close - $prevClose, 2) : null;
            $priceChangePct = ($priceChange !== null && $prevClose > 0)
                ? round(($priceChange / $prevClose) * 100, 2)
                : null;

            $volumeChange = ($volume !== null && $prevVolume !== null) ? $volume - $prevVolume : null;

            $orderBook = ($bids ?? 0) + ($offers ?? 0);
            $bidPressure = $orderBook > 0 ? round($bids / $orderBook, 4) : null;
            $offerPressure = $orderBook > 0 ? round($offers / $orderBook, 4) : null;

            // Relative volume uses the MEDIAN of the trailing normal-board
            // volume window - median resists distortion from block trades and
            // one-off spikes in thin counters, unlike a mean.
            $activityVolume = $row->normal_board_volume ?? $volume;
            $abnormalVolume = null;
            if ($activityVolume !== null && $volumeWindow !== []) {
                $baseline = $this->median($volumeWindow);
                $abnormalVolume = $baseline > 0 ? round($activityVolume / $baseline, 2) : null;
            }

            // Advance rolling baseline after computing the current day's ratio.
            if ($activityVolume !== null) {
                $volumeWindow[] = $activityVolume;
                if (count($volumeWindow) > self::ABNORMAL_VOLUME_WINDOW) {
                    array_shift($volumeWindow);
                }
            }

            $previous = $row;

            return [
                'trading_date' => $row->trading_date->format('Y-m-d'),
                'opening_price' => $row->opening_price !== null ? (float) $row->opening_price : null,
                'closing_price' => $close,
                'high' => $row->high !== null ? (float) $row->high : null,
                'low' => $row->low !== null ? (float) $row->low : null,
                'turnover' => $row->turnover !== null ? (float) $row->turnover : null,
                'market_cap' => $row->market_cap !== null ? (float) $row->market_cap : null,
                'deals' => $row->deals,
                'volume' => $volume,
                'normal_board_volume' => $row->normal_board_volume,
                'block_trade_volume' => $row->block_trade_volume,
                'outstanding_bids' => $bids,
                'outstanding_offers' => $offers,
                // Derived indicators (not persisted)
                'price_change' => $priceChange,
                'price_change_pct' => $priceChangePct,
                'volume_change' => $volumeChange,
                'bid_pressure' => $bidPressure,
                'offer_pressure' => $offerPressure,
                'abnormal_volume_ratio' => $abnormalVolume,
            ];
        });
    }

    /**
     * Lightweight chart series: only date, close, volume — no derived indicators.
     * Returns full range, ascending by date.
     *
     * @return list<array{date: string, close: float|null, volume: int|null}>
     */
    public function getChartSeries(Ticker $ticker, ?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        return $ticker->dailyPrices()
            ->when($from, fn ($q) => $q->whereDate('trading_date', '>=', $from->format('Y-m-d')))
            ->when($to, fn ($q) => $q->whereDate('trading_date', '<=', $to->format('Y-m-d')))
            ->orderBy('trading_date')
            ->get(['trading_date', 'closing_price', 'volume'])
            ->map(fn ($row) => [
                'date' => $row->trading_date->format('Y-m-d'),
                'close' => $row->closing_price !== null ? (float) $row->closing_price : null,
                'volume' => $row->volume !== null ? (int) $row->volume : null,
            ])
            ->all();
    }

    /**
     * Paginated history sorted most-recent-first.
     *
     * Derived indicators are computed over the full range first (they depend on
     * ordering / prior rows), then the collection is reversed and sliced.
     *
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    public function getHistoryPaginated(Ticker $ticker, ?CarbonInterface $from = null, ?CarbonInterface $to = null, int $page = 1, int $perPage = 30): array
    {
        $all = $this->getHistory($ticker, $from, $to)->reverse()->values();

        $total = $all->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));

        return [
            'data' => $all->slice(($page - 1) * $perPage, $perPage)->values()->all(),
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * @param  array<int, int|float>  $values
     */
    private function median(array $values): float
    {
        if ($values === []) {
            return 0.0;
        }

        sort($values);
        $count = count($values);
        $mid = intdiv($count, 2);

        return $count % 2 === 0
            ? ($values[$mid - 1] + $values[$mid]) / 2
            : (float) $values[$mid];
    }
}
