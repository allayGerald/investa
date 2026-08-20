<?php

namespace App\Services\Analysis;

/**
 * Relative volume (RVOL): today's normal-board volume versus the median of the
 * trailing window. Median (not mean) is used deliberately so a single block
 * trade or spike day does not distort the baseline in thin DSE counters.
 */
final class RelativeVolume
{
    /**
     * @param  array<int, int|null>  $normalVolumes  ascending by date; last element is the most recent day
     * @return array{rvol: float|null, baseline: float|null, state: string|null, obs: int, sufficient: bool}
     */
    public function compute(array $normalVolumes): array
    {
        $min = (int) config('analysis.min_obs.rvol', 5);
        $window = (int) config('analysis.rvol_window', 20);

        $today = end($normalVolumes);
        $today = $today === false ? null : $today;

        // Prior observations only (exclude today), most recent `window` of them.
        $prior = array_slice(array_slice($normalVolumes, 0, -1), -$window);
        $prior = array_values(array_filter($prior, fn ($v) => $v !== null));

        $obs = count($prior);

        if ($today === null || $obs < $min) {
            return ['rvol' => null, 'baseline' => null, 'state' => null, 'obs' => $obs, 'sufficient' => false];
        }

        $baseline = Math::median($prior);

        if ($baseline === null || $baseline <= 0) {
            return ['rvol' => null, 'baseline' => $baseline, 'state' => null, 'obs' => $obs, 'sufficient' => false];
        }

        $rvol = round($today / $baseline, 2);

        return [
            'rvol' => $rvol,
            'baseline' => round($baseline, 0),
            'state' => $this->classify($rvol),
            'obs' => $obs,
            'sufficient' => true,
        ];
    }

    private function classify(float $rvol): string
    {
        $bands = config('analysis.rvol_bands');

        return match (true) {
            $rvol < $bands['below'] => 'below',
            $rvol > $bands['exceptional'] => 'exceptional',
            $rvol >= $bands['above'] => 'above',
            default => 'normal',
        };
    }
}
