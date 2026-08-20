<?php

namespace App\Services\Analysis;

/**
 * Derives trend posture from moving averages and swing structure.
 *
 * Moving averages fill progressively: the value is the average of however many
 * observations are available (up to the period), tagged with an observation
 * count, and only flagged `sufficient` once the full period is present. This
 * lets a useful line appear early while being honest about its maturity.
 */
final class TrendAnalyzer
{
    /**
     * @param  array<int, float>  $closes  ascending by date
     * @return array{
     *     ma_short: float|null, ma_short_obs: int, ma_short_sufficient: bool,
     *     ma_long: float|null, ma_long_obs: int, ma_long_sufficient: bool,
     *     state: string|null, confidence: string, detail: string
     * }
     */
    public function analyze(array $closes): array
    {
        $closes = array_values(array_filter($closes, fn ($c) => $c !== null));

        $shortP = (int) config('analysis.ma.short', 20);
        $longP = (int) config('analysis.ma.long', 50);
        $minTrend = (int) config('analysis.min_obs.trend', 10);

        $count = count($closes);

        $short = $this->movingAverage($closes, $shortP);
        $long = $this->movingAverage($closes, $longP);

        if ($count < $minTrend) {
            return [
                'ma_short' => $short['value'], 'ma_short_obs' => $short['obs'], 'ma_short_sufficient' => $short['sufficient'],
                'ma_long' => $long['value'], 'ma_long_obs' => $long['obs'], 'ma_long_sufficient' => $long['sufficient'],
                'state' => null,
                'confidence' => 'none',
                'detail' => "Not enough history yet ({$count} obs).",
            ];
        }

        $price = end($closes);
        $structure = $this->swingStructure($closes);

        // Score: price vs short MA, short vs long MA slope, and swing structure.
        $score = 0;

        if ($short['value'] !== null) {
            $score += $price > $short['value'] ? 1 : ($price < $short['value'] ? -1 : 0);
        }

        if ($short['value'] !== null && $long['value'] !== null && $long['sufficient']) {
            $score += $short['value'] > $long['value'] ? 1 : ($short['value'] < $long['value'] ? -1 : 0);
        }

        $score += $structure['score'];

        $state = match (true) {
            $score >= 2 => 'bullish',
            $score <= -2 => 'bearish',
            default => 'neutral',
        };

        return [
            'ma_short' => $short['value'], 'ma_short_obs' => $short['obs'], 'ma_short_sufficient' => $short['sufficient'],
            'ma_long' => $long['value'], 'ma_long_obs' => $long['obs'], 'ma_long_sufficient' => $long['sufficient'],
            'state' => $state,
            'confidence' => Math::confidence($count, (int) config('analysis.min_obs.posture_confidence', 20)),
            'detail' => $structure['detail'],
        ];
    }

    /**
     * Rolling moving-average value on the most recent bars, filling progressively.
     *
     * @param  array<int, float>  $closes
     * @return array{value: float|null, obs: int, sufficient: bool}
     */
    public function movingAverage(array $closes, int $period): array
    {
        $count = count($closes);

        if ($count === 0) {
            return ['value' => null, 'obs' => 0, 'sufficient' => false];
        }

        $slice = array_slice($closes, -$period);
        $obs = count($slice);

        return [
            'value' => round(array_sum($slice) / $obs, 2),
            'obs' => $obs,
            'sufficient' => $obs >= $period,
        ];
    }

    /**
     * Classify swing structure over the recent window as higher-highs/lows,
     * lower-highs/lows, or mixed/ranging.
     *
     * @param  array<int, float>  $closes
     * @return array{score: int, detail: string}
     */
    private function swingStructure(array $closes): array
    {
        // Compare the recent half against the prior half of the window.
        $count = count($closes);
        $half = intdiv($count, 2);
        $recent = array_slice($closes, -$half);
        $prior = array_slice($closes, 0, $count - $half);

        $recentHigh = max($recent);
        $recentLow = min($recent);
        $priorHigh = max($prior);
        $priorLow = min($prior);

        $higherHigh = $recentHigh > $priorHigh;
        $higherLow = $recentLow > $priorLow;
        $lowerHigh = $recentHigh < $priorHigh;
        $lowerLow = $recentLow < $priorLow;

        if ($higherHigh && $higherLow) {
            return ['score' => 1, 'detail' => 'Higher highs and higher lows.'];
        }

        if ($lowerHigh && $lowerLow) {
            return ['score' => -1, 'detail' => 'Lower highs and lower lows.'];
        }

        return ['score' => 0, 'detail' => 'Ranging / no clean directional structure yet.'];
    }
}
