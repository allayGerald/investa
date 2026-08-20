<?php

namespace Tests\Unit\Analysis;

use App\Services\Analysis\RelativeVolume;
use Tests\TestCase;

class RelativeVolumeTest extends TestCase
{
    private RelativeVolume $rvol;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rvol = new RelativeVolume();
    }

    public function test_uses_median_baseline_and_flags_exceptional_volume(): void
    {
        // A single earlier spike must not inflate the baseline (median is robust).
        $volumes = [100, 100, 5000, 100, 100, 300];

        $result = $this->rvol->compute($volumes);

        $this->assertTrue($result['sufficient']);
        $this->assertSame(100.0, $result['baseline']);
        $this->assertSame(3.0, $result['rvol']);
        $this->assertSame('exceptional', $result['state']);
    }

    public function test_below_average_volume(): void
    {
        $volumes = [1000, 1000, 1000, 1000, 1000, 400];

        $result = $this->rvol->compute($volumes);

        $this->assertSame('below', $result['state']);
    }

    public function test_insufficient_history(): void
    {
        $volumes = [100, 100, 100]; // fewer than the minimum prior observations

        $result = $this->rvol->compute($volumes);

        $this->assertFalse($result['sufficient']);
        $this->assertNull($result['rvol']);
    }

    public function test_ignores_missing_days_in_baseline(): void
    {
        $volumes = [100, null, 100, 100, 100, 100, 250];

        $result = $this->rvol->compute($volumes);

        $this->assertTrue($result['sufficient']);
        $this->assertSame(100.0, $result['baseline']);
    }
}
