<?php

namespace App\Services\Analysis;

use App\Models\Ticker;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Orchestrates the analysis calculators into a single decision-support
 * assessment for a ticker.
 *
 * Design principles:
 *  - Two clearly separated read-outs: long-term posture and short-term timing.
 *  - Every dimension carries a confidence driven purely by how many
 *    observations are available; nothing is fabricated below its minimum.
 *  - No blended black-box score and no BUY/SELL call - only evidence-based
 *    labels the UI can explain.
 */
class TickerAnalysisService
{
    public function __construct(
        private readonly RelativeVolume $relativeVolume,
        private readonly TrendAnalyzer $trendAnalyzer,
        private readonly Volatility $volatility,
        private readonly SupportResistance $supportResistance,
        private readonly OrderFlow $orderFlow,
        private readonly AccumulationLine $accumulationLine,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function analyze(Ticker $ticker, ?CarbonInterface $to = null): array
    {
        $window = (int) config('analysis.window_days', 90);

        $rows = $ticker->dailyPrices()
            ->when($to, fn ($q) => $q->whereDate('trading_date', '<=', $to->format('Y-m-d')))
            ->orderByDesc('trading_date')
            ->limit($window)
            ->get()
            ->reverse()
            ->values();

        $obs = $rows->count();

        if ($obs === 0) {
            return ['available' => false, 'obs_count' => 0];
        }

        $closes = $rows->map(fn ($r) => $r->closing_price !== null ? (float) $r->closing_price : null)->all();
        $normalVolumes = $rows->map(fn ($r) => $r->normal_board_volume)->all();

        $last = $rows->last();
        $price = $last->closing_price !== null ? (float) $last->closing_price : null;

        // --- Individual dimensions -------------------------------------------
        $trend = $this->trendAnalyzer->analyze($closes);
        $rvol = $this->relativeVolume->compute($normalVolumes);

        $volatility = $this->volatility->compute($rows->map(fn ($r) => [
            'close' => $r->closing_price !== null ? (float) $r->closing_price : null,
            'high' => $r->high !== null ? (float) $r->high : null,
            'low' => $r->low !== null ? (float) $r->low : null,
            'volume' => $r->normal_board_volume,
        ])->all());

        $sr = $price !== null
            ? $this->supportResistance->compute($rows->map(fn ($r) => [
                'high' => $r->high !== null ? (float) $r->high : null,
                'low' => $r->low !== null ? (float) $r->low : null,
                'close' => $r->closing_price !== null ? (float) $r->closing_price : null,
            ])->all(), $price)
            : ['support' => null, 'resistance' => null, 'levels' => [], 'obs' => $obs, 'sufficient' => false];

        $priceChangePct = $this->latestChangePct($closes);

        $orderFlow = $this->orderFlow->compute(
            $last->outstanding_bids,
            $last->outstanding_offers,
            $priceChangePct,
            $last->normal_board_volume,
        );

        $accumulation = $this->accumulationLine->compute($rows->map(fn ($r) => [
            'close' => $r->closing_price !== null ? (float) $r->closing_price : null,
            'normal_volume' => $r->normal_board_volume,
        ])->all());

        $momentum = $this->momentum($closes, $volatility['typical_move_pct']);
        $riskReward = $this->riskReward($price, $sr['support'], $sr['resistance']);

        return [
            'available' => true,
            'as_of' => $last->trading_date->format('Y-m-d'),
            'obs_count' => $obs,
            'price' => $price,
            'long_term' => $this->longTermPosture($trend, $accumulation),
            'short_term' => $this->shortTermTiming($trend, $rvol, $orderFlow, $momentum, $price, $sr),
            'trend' => $trend,
            'momentum' => $momentum,
            'relative_volume' => $rvol,
            'volatility' => $volatility,
            'support' => $sr['support'],
            'resistance' => $sr['resistance'],
            'sr_levels' => $sr['levels'],
            'sr_sufficient' => $sr['sufficient'],
            'risk_reward' => $riskReward,
            'order_flow' => $orderFlow,
            'accumulation' => $accumulation,
            'series' => $this->buildSeries($rows, $accumulation['line']),
        ];
    }

    /**
     * @param  array<int, float|null>  $closes
     */
    private function latestChangePct(array $closes): ?float
    {
        $filtered = array_values(array_filter($closes, fn ($c) => $c !== null));
        $n = count($filtered);

        if ($n < 2 || $filtered[$n - 2] <= 0) {
            return null;
        }

        return round((($filtered[$n - 1] - $filtered[$n - 2]) / $filtered[$n - 2]) * 100, 2);
    }

    /**
     * Recent (5-obs) move judged against the counter's own typical daily move.
     *
     * @param  array<int, float|null>  $closes
     * @return array{state: string|null, change_pct: float|null, sufficient: bool}
     */
    private function momentum(array $closes, ?float $typicalMovePct): array
    {
        $filtered = array_values(array_filter($closes, fn ($c) => $c !== null));
        $n = count($filtered);

        if ($n < 6) {
            return ['state' => null, 'change_pct' => null, 'sufficient' => false];
        }

        $lookback = min(5, $n - 1);
        $base = $filtered[$n - 1 - $lookback];

        if ($base <= 0) {
            return ['state' => null, 'change_pct' => null, 'sufficient' => false];
        }

        $changePct = round((($filtered[$n - 1] - $base) / $base) * 100, 2);

        // Scale the move by the counter's own volatility so "strong" is relative.
        $unit = $typicalMovePct !== null && $typicalMovePct > 0 ? $typicalMovePct : 1.0;
        $magnitude = abs($changePct) / ($unit * $lookback);

        $state = match (true) {
            $magnitude >= 1.0 => 'strong',
            $magnitude >= 0.4 => 'moderate',
            default => 'weak',
        };

        return ['state' => $state, 'change_pct' => $changePct, 'sufficient' => true];
    }

    private function riskReward(?float $price, ?float $support, ?float $resistance): ?array
    {
        if ($price === null || $support === null || $resistance === null) {
            return null;
        }

        $risk = $price - $support;
        $reward = $resistance - $price;

        if ($risk <= 0 || $reward <= 0) {
            return null;
        }

        return [
            'ratio' => round($reward / $risk, 1),
            'risk' => round($risk, 2),
            'reward' => round($reward, 2),
        ];
    }

    /**
     * Long-term posture from trend structure reinforced by money-flow.
     *
     * @param  array<string, mixed>  $trend
     * @param  array<string, mixed>  $accumulation
     * @return array{posture: string|null, confidence: string, evidence: array<int, string>}
     */
    private function longTermPosture(array $trend, array $accumulation): array
    {
        if ($trend['state'] === null) {
            return ['posture' => null, 'confidence' => 'none', 'evidence' => [$trend['detail']]];
        }

        $evidence = ["Trend: {$trend['detail']}"];
        $posture = $trend['state'];

        // Money-flow can nudge a neutral trend or reinforce agreement.
        if ($accumulation['state'] === 'accumulation') {
            $evidence[] = 'Money flow: '.$accumulation['detail'];
            if ($posture === 'neutral') {
                $posture = 'bullish';
            }
        } elseif ($accumulation['state'] === 'distribution') {
            $evidence[] = 'Money flow: '.$accumulation['detail'];
            if ($posture === 'neutral') {
                $posture = 'bearish';
            }
        }

        return ['posture' => $posture, 'confidence' => $trend['confidence'], 'evidence' => $evidence];
    }

    /**
     * Short-term timing from price vs short MA, relative volume, confirmed order
     * pressure, momentum and breakouts.
     *
     * @param  array<string, mixed>  $trend
     * @param  array<string, mixed>  $rvol
     * @param  array<string, mixed>  $orderFlow
     * @param  array<string, mixed>  $momentum
     * @param  array<string, mixed>  $sr
     * @return array{timing: string|null, confidence: string, evidence: array<int, string>}
     */
    private function shortTermTiming(array $trend, array $rvol, array $orderFlow, array $momentum, ?float $price, array $sr): array
    {
        $evidence = [];
        $score = 0;

        if ($price !== null && $trend['ma_short'] !== null) {
            $above = $price > $trend['ma_short'];
            $score += $above ? 1 : -1;
            $evidence[] = 'Price '.($above ? 'above' : 'below').' short moving average.';
        }

        if ($momentum['state'] !== null && $momentum['change_pct'] !== null) {
            if ($momentum['state'] !== 'weak') {
                $score += $momentum['change_pct'] > 0 ? 1 : -1;
            }
            $evidence[] = "Momentum: {$momentum['state']} ({$momentum['change_pct']}% over recent sessions).";
        }

        // Only confirmed order pressure counts toward timing.
        if ($orderFlow['confirmed'] && $orderFlow['state'] === 'buyer_heavy') {
            $score += 1;
            $evidence[] = $orderFlow['detail'];
        } elseif ($orderFlow['confirmed'] && $orderFlow['state'] === 'seller_heavy') {
            $score -= 1;
            $evidence[] = $orderFlow['detail'];
        } elseif ($orderFlow['state'] !== null && ! $orderFlow['confirmed']) {
            $evidence[] = $orderFlow['detail'];
        }

        // Breakout: price clearing recent resistance on above-normal volume.
        if ($price !== null && $sr['resistance'] === null && $sr['sufficient'] && in_array($rvol['state'], ['above', 'exceptional'], true)) {
            $score += 1;
            $evidence[] = 'Trading above recent resistance on above-normal volume (possible breakout).';
        }

        if (in_array($rvol['state'], ['above', 'exceptional'], true)) {
            $evidence[] = "Relative volume {$rvol['rvol']}x median - activity is elevated.";
        } elseif ($rvol['state'] === 'below') {
            $evidence[] = 'Below-average volume - moves carry less conviction.';
        }

        // Confidence gated by the least mature key input (trend history).
        $confidence = $trend['confidence'];

        if ($confidence === 'none' && $momentum['state'] === null) {
            return ['timing' => null, 'confidence' => 'none', 'evidence' => $evidence ?: ['Not enough history yet.']];
        }

        $timing = match (true) {
            $score >= 2 => 'favourable',
            $score <= -2 => 'unfavourable',
            default => 'watch',
        };

        return ['timing' => $timing, 'confidence' => $confidence, 'evidence' => $evidence];
    }

    /**
     * @param  Collection<int, \App\Models\TickerDailyPrice>  $rows
     * @param  array<int, int>  $accumulationLine
     * @return array<int, array<string, mixed>>
     */
    private function buildSeries(Collection $rows, array $accumulationLine): array
    {
        $shortP = (int) config('analysis.ma.short', 20);
        $longP = (int) config('analysis.ma.long', 50);

        $closes = $rows->map(fn ($r) => $r->closing_price !== null ? (float) $r->closing_price : null)->all();

        $series = [];

        foreach ($rows->values() as $i => $row) {
            $upto = array_values(array_filter(array_slice($closes, 0, $i + 1), fn ($c) => $c !== null));

            $series[] = [
                'date' => $row->trading_date->format('Y-m-d'),
                'close' => $row->closing_price !== null ? (float) $row->closing_price : null,
                'volume' => $row->normal_board_volume,
                'ma_short' => count($upto) > 0 ? round(array_sum(array_slice($upto, -$shortP)) / min(count($upto), $shortP), 2) : null,
                'ma_long' => count($upto) >= $longP ? round(array_sum(array_slice($upto, -$longP)) / $longP, 2) : null,
                'accumulation' => $accumulationLine[$i] ?? null,
            ];
        }

        return $series;
    }
}
