<?php

namespace App\Services\Analysis;

/**
 * Small numeric helpers shared by the analysis calculators. Kept dependency-free
 * and pure so each can be unit tested in isolation.
 */
final class Math
{
    /**
     * @param  array<int, float|int>  $values
     */
    public static function mean(array $values): ?float
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null));

        if ($values === []) {
            return null;
        }

        return array_sum($values) / count($values);
    }

    /**
     * @param  array<int, float|int>  $values
     */
    public static function median(array $values): ?float
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null));

        if ($values === []) {
            return null;
        }

        sort($values);
        $count = count($values);
        $mid = intdiv($count, 2);

        return $count % 2 === 0
            ? ($values[$mid - 1] + $values[$mid]) / 2
            : (float) $values[$mid];
    }

    /**
     * Sample standard deviation. Null when fewer than two values.
     *
     * @param  array<int, float|int>  $values
     */
    public static function stdDev(array $values): ?float
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null));
        $count = count($values);

        if ($count < 2) {
            return null;
        }

        $mean = array_sum($values) / $count;
        $variance = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / ($count - 1);

        return sqrt($variance);
    }

    /**
     * Day-over-day percentage returns from a close series.
     *
     * @param  array<int, float>  $closes
     * @return array<int, float>
     */
    public static function returnsPct(array $closes): array
    {
        $returns = [];
        $prev = null;

        foreach ($closes as $close) {
            if ($prev !== null && $prev > 0 && $close !== null) {
                $returns[] = (($close - $prev) / $prev) * 100;
            }
            if ($close !== null) {
                $prev = $close;
            }
        }

        return $returns;
    }

    /**
     * Map an observation count to a coarse confidence label given the minimum
     * required for the metric to be meaningful.
     */
    public static function confidence(int $obs, int $min): string
    {
        return match (true) {
            $obs < $min => 'none',
            $obs < $min * 1.5 => 'low',
            $obs < $min * 3 => 'medium',
            default => 'high',
        };
    }
}
