<?php

namespace App\Services\Analysis;

/**
 * Price-risk measures suited to daily, often-illiquid DSE data.
 *
 * Close-to-close return dispersion is the primary measure because it survives
 * the many days where high == low == close. ATR% is offered only as a secondary
 * figure, computed from days that actually had a real intraday range and volume.
 */
final class Volatility
{
    /**
     * @param  array<int, array{close: float|null, high: float|null, low: float|null, volume: int|null}>  $rows  ascending by date
     * @return array{daily_volatility_pct: float|null, typical_move_pct: float|null, atr_pct: float|null, obs: int, sufficient: bool}
     */
    public function compute(array $rows): array
    {
        $min = (int) config('analysis.min_obs.volatility', 10);

        $closes = array_values(array_filter(array_map(fn ($r) => $r['close'], $rows), fn ($c) => $c !== null));
        $returns = Math::returnsPct($closes);
        $obs = count($returns);

        if ($obs < $min) {
            return [
                'daily_volatility_pct' => null,
                'typical_move_pct' => null,
                'atr_pct' => null,
                'obs' => $obs,
                'sufficient' => false,
            ];
        }

        $std = Math::stdDev($returns);
        $typical = Math::median(array_map('abs', $returns));

        return [
            'daily_volatility_pct' => $std !== null ? round($std, 2) : null,
            'typical_move_pct' => $typical !== null ? round($typical, 2) : null,
            'atr_pct' => $this->atrPct($rows),
            'obs' => $obs,
            'sufficient' => true,
        ];
    }

    /**
     * Average true range as a percentage of the latest close, using only bars
     * with a genuine range on an active (volume > 0) day. Null when too few
     * such bars exist.
     *
     * @param  array<int, array{close: float|null, high: float|null, low: float|null, volume: int|null}>  $rows
     */
    private function atrPct(array $rows): ?float
    {
        $trueRanges = [];
        $prevClose = null;

        foreach ($rows as $row) {
            $high = $row['high'];
            $low = $row['low'];
            $close = $row['close'];
            $volume = $row['volume'] ?? 0;

            if ($high !== null && $low !== null && $high > $low && $volume > 0) {
                $range = $high - $low;

                if ($prevClose !== null) {
                    $range = max($range, abs($high - $prevClose), abs($low - $prevClose));
                }

                $trueRanges[] = $range;
            }

            if ($close !== null) {
                $prevClose = $close;
            }
        }

        if (count($trueRanges) < 5 || $prevClose === null || $prevClose <= 0) {
            return null;
        }

        $atr = array_sum($trueRanges) / count($trueRanges);

        return round(($atr / $prevClose) * 100, 2);
    }
}
