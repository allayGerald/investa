<?php

namespace App\Services\Analysis;

/**
 * Observed support/resistance from swing pivots, with a sparse-data fallback to
 * the window's extreme low/high. No fitted trendlines - on thin markets the
 * levels that matter are prices that actually traded and were revisited.
 */
final class SupportResistance
{
    /**
     * @param  array<int, array{high: float|null, low: float|null, close: float|null}>  $rows  ascending by date
     * @return array{
     *     support: float|null, resistance: float|null,
     *     levels: array<int, array{price: float, type: string, touches: int}>,
     *     obs: int, sufficient: bool
     * }
     */
    public function compute(array $rows, float $price): array
    {
        $min = (int) config('analysis.min_obs.support_resistance', 10);
        $obs = count($rows);

        if ($obs < $min) {
            return ['support' => null, 'resistance' => null, 'levels' => [], 'obs' => $obs, 'sufficient' => false];
        }

        $levels = $this->pivotLevels($rows);

        // Fallback to window extremes if pivots are too sparse.
        if ($levels === []) {
            $highs = array_filter(array_map(fn ($r) => $r['high'], $rows), fn ($v) => $v !== null);
            $lows = array_filter(array_map(fn ($r) => $r['low'], $rows), fn ($v) => $v !== null);

            $levels = [];
            if ($highs !== []) {
                $levels[] = ['price' => (float) max($highs), 'type' => 'resistance', 'touches' => 1];
            }
            if ($lows !== []) {
                $levels[] = ['price' => (float) min($lows), 'type' => 'support', 'touches' => 1];
            }
        }

        $support = null;
        $resistance = null;

        foreach ($levels as $level) {
            if ($level['price'] < $price && ($support === null || $level['price'] > $support)) {
                $support = $level['price'];
            }
            if ($level['price'] > $price && ($resistance === null || $level['price'] < $resistance)) {
                $resistance = $level['price'];
            }
        }

        return [
            'support' => $support,
            'resistance' => $resistance,
            'levels' => $levels,
            'obs' => $obs,
            'sufficient' => true,
        ];
    }

    /**
     * Local swing highs/lows (a bar whose high/low is the extreme within +/-1
     * neighbour), clustered so near-identical prices count as repeat touches.
     *
     * @param  array<int, array{high: float|null, low: float|null, close: float|null}>  $rows
     * @return array<int, array{price: float, type: string, touches: int}>
     */
    private function pivotLevels(array $rows): array
    {
        $raw = [];
        $n = count($rows);

        for ($i = 1; $i < $n - 1; $i++) {
            $prev = $rows[$i - 1];
            $curr = $rows[$i];
            $next = $rows[$i + 1];

            if ($curr['high'] !== null && $prev['high'] !== null && $next['high'] !== null
                && $curr['high'] >= $prev['high'] && $curr['high'] >= $next['high']) {
                $raw[] = ['price' => (float) $curr['high'], 'type' => 'resistance'];
            }

            if ($curr['low'] !== null && $prev['low'] !== null && $next['low'] !== null
                && $curr['low'] <= $prev['low'] && $curr['low'] <= $next['low']) {
                $raw[] = ['price' => (float) $curr['low'], 'type' => 'support'];
            }
        }

        return $this->cluster($raw);
    }

    /**
     * Merge levels within 1% of each other, accumulating touch counts.
     *
     * @param  array<int, array{price: float, type: string}>  $raw
     * @return array<int, array{price: float, type: string, touches: int}>
     */
    private function cluster(array $raw): array
    {
        $clusters = [];

        foreach ($raw as $level) {
            $merged = false;

            foreach ($clusters as &$cluster) {
                if ($cluster['type'] === $level['type']
                    && abs($cluster['price'] - $level['price']) / max($cluster['price'], 1) <= 0.01) {
                    $cluster['touches']++;
                    $cluster['price'] = round(($cluster['price'] + $level['price']) / 2, 2);
                    $merged = true;
                    break;
                }
            }
            unset($cluster);

            if (! $merged) {
                $clusters[] = ['price' => round($level['price'], 2), 'type' => $level['type'], 'touches' => 1];
            }
        }

        return $clusters;
    }
}
