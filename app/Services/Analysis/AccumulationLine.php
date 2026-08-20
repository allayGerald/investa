<?php

namespace App\Services\Analysis;

/**
 * Cumulative signed normal-board volume (OBV-style, using normal_board_volume
 * so block trades don't distort it). Rising while price is flat/down suggests
 * quiet accumulation; falling while price is flat/up suggests distribution.
 */
final class AccumulationLine
{
    /**
     * @param  array<int, array{close: float|null, normal_volume: int|null}>  $rows  ascending by date
     * @return array{
     *     line: array<int, int>, state: string|null, divergence: bool, detail: string
     * }
     */
    public function compute(array $rows): array
    {
        $line = [];
        $cumulative = 0;
        $prevClose = null;

        foreach ($rows as $row) {
            $close = $row['close'];
            $vol = $row['normal_volume'] ?? 0;

            if ($prevClose !== null && $close !== null) {
                if ($close > $prevClose) {
                    $cumulative += $vol;
                } elseif ($close < $prevClose) {
                    $cumulative -= $vol;
                }
            }

            $line[] = $cumulative;

            if ($close !== null) {
                $prevClose = $close;
            }
        }

        if (count($line) < 5) {
            return ['line' => $line, 'state' => null, 'divergence' => false, 'detail' => 'Not enough history yet.'];
        }

        $closes = array_values(array_filter(array_map(fn ($r) => $r['close'], $rows), fn ($c) => $c !== null));

        $adSlope = $this->slopeSign(array_slice($line, -(int) ceil(count($line) / 2)));
        $priceSlope = $this->slopeSign(array_slice($closes, -(int) ceil(count($closes) / 2)));

        $state = match ($adSlope) {
            1 => 'accumulation',
            -1 => 'distribution',
            default => 'neutral',
        };

        // Divergence: money-flow direction disagrees with price direction.
        $divergence = $adSlope !== 0 && $priceSlope !== 0 && $adSlope !== $priceSlope;

        $detail = match (true) {
            $divergence && $state === 'accumulation' => 'Accumulation while price is soft - possible quiet buying.',
            $divergence && $state === 'distribution' => 'Distribution while price holds - possible quiet selling.',
            $state === 'accumulation' => 'Volume flowing in line with rising price.',
            $state === 'distribution' => 'Volume flowing out in line with falling price.',
            default => 'No clear net flow.',
        };

        return ['line' => $line, 'state' => $state, 'divergence' => $divergence, 'detail' => $detail];
    }

    /**
     * Sign of the least-squares slope of a series: 1 up, -1 down, 0 flat.
     *
     * @param  array<int, float|int>  $values
     */
    private function slopeSign(array $values): int
    {
        $n = count($values);

        if ($n < 2) {
            return 0;
        }

        $values = array_values($values);
        $sumX = $sumY = $sumXY = $sumXX = 0.0;

        foreach ($values as $x => $y) {
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }

        $denominator = ($n * $sumXX) - ($sumX ** 2);

        if ($denominator == 0.0) {
            return 0;
        }

        $slope = (($n * $sumXY) - ($sumX * $sumY)) / $denominator;

        // Treat a negligible slope as flat relative to the value scale.
        $scale = max(abs(Math::mean($values) ?? 1), 1);
        $threshold = $scale * 0.001;

        return match (true) {
            $slope > $threshold => 1,
            $slope < -$threshold => -1,
            default => 0,
        };
    }
}
