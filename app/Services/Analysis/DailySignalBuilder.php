<?php

namespace App\Services\Analysis;

use App\Models\Ticker;
use App\Models\TickerDailySignal;

/**
 * Builds/refreshes the persisted per-day condition snapshot (ticker_daily_signals)
 * from the raw price history. Idempotent: safe to re-run after logic changes or
 * for backfills. Forward-return columns are filled in once the future day
 * exists, so historical outcome studies need no reprocessing later.
 */
class DailySignalBuilder
{
    /** Forward-return horizons (trading observations) to record. */
    private const HORIZONS = [1 => 'fwd_return_1d', 5 => 'fwd_return_5d', 20 => 'fwd_return_20d'];

    public function __construct(private readonly TickerAnalysisService $analysis) {}

    /**
     * Build signals for every ticker with price history.
     */
    public function buildAll(): int
    {
        $total = 0;

        Ticker::query()->whereHas('dailyPrices')->each(function (Ticker $ticker) use (&$total) {
            $total += $this->build($ticker);
        });

        return $total;
    }

    /**
     * Build (upsert) signals for a single ticker across all its trading dates,
     * then backfill forward returns. Returns the number of dates processed.
     */
    public function build(Ticker $ticker): int
    {
        $dates = $ticker->dailyPrices()
            ->orderBy('trading_date')
            ->pluck('trading_date');

        if ($dates->isEmpty()) {
            return 0;
        }

        foreach ($dates as $date) {
            $assessment = $this->analysis->analyze($ticker, $date);

            if (($assessment['available'] ?? false) !== true) {
                continue;
            }

            TickerDailySignal::updateOrCreate(
                ['ticker_id' => $ticker->id, 'trading_date' => $date->format('Y-m-d')],
                $this->toAttributes($assessment),
            );
        }

        $this->backfillForwardReturns($ticker);

        return $dates->count();
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function toAttributes(array $a): array
    {
        return [
            'price' => $a['price'] ?? null,
            'ma_short' => $a['trend']['ma_short'] ?? null,
            'ma_long' => $a['trend']['ma_long'] ?? null,
            'rvol' => $a['relative_volume']['rvol'] ?? null,
            'volatility_pct' => $a['volatility']['daily_volatility_pct'] ?? null,
            'nearest_support' => $a['support'] ?? null,
            'nearest_resistance' => $a['resistance'] ?? null,
            'trend_state' => $a['trend']['state'] ?? null,
            'momentum_state' => $a['momentum']['state'] ?? null,
            'order_state' => $a['order_flow']['state'] ?? null,
            'order_confirmed' => (bool) ($a['order_flow']['confirmed'] ?? false),
            'condition_tags' => $this->deriveTags($a),
            'obs_count' => $a['obs_count'] ?? 0,
        ];
    }

    /**
     * Compact, searchable set of condition tags for later similar-conditions
     * lookups.
     *
     * @param  array<string, mixed>  $a
     * @return array<int, string>
     */
    private function deriveTags(array $a): array
    {
        $tags = [];

        $trend = $a['trend']['state'] ?? null;
        if ($trend === 'bullish') {
            $tags[] = 'uptrend';
        } elseif ($trend === 'bearish') {
            $tags[] = 'downtrend';
        }

        $rvolState = $a['relative_volume']['state'] ?? null;
        if (in_array($rvolState, ['above', 'exceptional'], true)) {
            $tags[] = 'high_rel_volume';
        } elseif ($rvolState === 'below') {
            $tags[] = 'low_rel_volume';
        }

        if (($a['momentum']['state'] ?? null) === 'strong') {
            $tags[] = 'strong_momentum';
        }

        $accumulation = $a['accumulation']['state'] ?? null;
        if ($accumulation === 'accumulation') {
            $tags[] = 'accumulation';
        } elseif ($accumulation === 'distribution') {
            $tags[] = 'distribution';
        }
        if ($a['accumulation']['divergence'] ?? false) {
            $tags[] = 'flow_price_divergence';
        }

        $orderState = $a['order_flow']['state'] ?? null;
        $confirmed = $a['order_flow']['confirmed'] ?? false;
        if ($orderState === 'buyer_heavy') {
            $tags[] = $confirmed ? 'buyer_pressure_confirmed' : 'buyer_pressure_unconfirmed';
        } elseif ($orderState === 'seller_heavy') {
            $tags[] = $confirmed ? 'seller_pressure_confirmed' : 'seller_pressure_unconfirmed';
        }

        // Breakout: clearing recent resistance on elevated volume.
        if (($a['sr_sufficient'] ?? false)
            && ($a['resistance'] ?? null) === null
            && in_array($rvolState, ['above', 'exceptional'], true)) {
            $tags[] = 'breakout';
        }

        return $tags;
    }

    /**
     * Fill fwd_return_Nd for the ticker's signal rows using the close series.
     */
    private function backfillForwardReturns(Ticker $ticker): void
    {
        $signals = TickerDailySignal::query()
            ->where('ticker_id', $ticker->id)
            ->orderBy('trading_date')
            ->get(['id', 'price']);

        $prices = $signals->pluck('price')->map(fn ($p) => $p !== null ? (float) $p : null)->all();

        foreach ($signals->values() as $i => $signal) {
            $base = $prices[$i];

            if ($base === null || $base <= 0) {
                continue;
            }

            $updates = [];

            foreach (self::HORIZONS as $offset => $column) {
                $future = $prices[$i + $offset] ?? null;
                if ($future !== null) {
                    $updates[$column] = round((($future - $base) / $base) * 100, 2);
                }
            }

            if ($updates !== []) {
                $signal->forceFill($updates)->save();
            }
        }
    }
}
