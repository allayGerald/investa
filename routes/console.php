<?php

use App\Jobs\ImportLatestDseReportJob;
use App\Jobs\UpdateDSEPricesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new UpdateDSEPricesJob)
    ->cron('*/' . config('services.dse.fetch_interval_minutes', 60) . ' * * * *')
    ->timezone(config('app.timezone'))
    ->name('dse-price-update')
    ->withoutOverlapping()
    ->onOneServer();

// Ingest the latest published daily report after market close on weekdays.
// The job itself is idempotent and skips already-stored / non-trading dates.
Schedule::job(new ImportLatestDseReportJob)
    ->weekdays()
    ->at('18:00')
    ->timezone(config('app.timezone'))
    ->name('dse-daily-report-import')
    ->withoutOverlapping()
    ->onOneServer();
