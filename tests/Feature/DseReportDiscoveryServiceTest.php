<?php

namespace Tests\Feature;

use App\Services\Dse\DseReportDiscoveryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DseReportDiscoveryServiceTest extends TestCase
{
    private function listingHtml(): string
    {
        return <<<'HTML'
        <html><body>
            <div class="card">
                <div class="ps-2 pe-2">
                    <p class="card-text"><span>Date: </span> 18<suz>th</suz> August 2026</p>
                </div>
                <div class="ms-2">
                    <a target="_blank" href="https://dse.co.tz/get/daily/report/TOKEN18">View</a>
                </div>
            </div>
            <div class="card">
                <div class="ps-2 pe-2">
                    <p class="card-text"><span>Date: </span> 14<suz>th</suz> August 2026</p>
                </div>
                <div class="ms-2">
                    <a target="_blank" href="https://dse.co.tz/get/daily/report/TOKEN14">View</a>
                </div>
            </div>
        </body></html>
        HTML;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.dse.reports_listing_url' => 'https://dse.co.tz/']);

        Http::fake([
            'https://dse.co.tz/' => Http::response($this->listingHtml(), 200),
        ]);
    }

    public function test_discovers_report_dates_and_urls(): void
    {
        $reports = (new DseReportDiscoveryService())->discover();

        $this->assertCount(2, $reports);
        $this->assertSame('2026-08-18', $reports[0]['date']->format('Y-m-d'));
        $this->assertSame('https://dse.co.tz/get/daily/report/TOKEN18', $reports[0]['url']);
    }

    public function test_filters_by_date_range(): void
    {
        $reports = (new DseReportDiscoveryService())->discover(
            Carbon::parse('2026-08-15'),
            Carbon::parse('2026-08-19'),
        );

        $this->assertCount(1, $reports);
        $this->assertSame('2026-08-18', $reports[0]['date']->format('Y-m-d'));
    }
}
