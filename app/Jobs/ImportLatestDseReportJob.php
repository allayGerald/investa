<?php

namespace App\Jobs;

use App\Models\TickerDailyPrice;
use App\Services\Analysis\DailySignalBuilder;
use App\Services\Dse\DseCalendar;
use App\Services\Dse\DseMarketDataImporter;
use App\Services\Dse\DseReportDiscoveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Imports the most recent DSE daily report that has not yet been stored.
 *
 * Idempotent: dates already present in ticker_daily_prices are skipped, so it
 * is safe to run on a schedule.
 */
class ImportLatestDseReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 180, 300];

    public function handle(
        DseReportDiscoveryService $discovery,
        DseMarketDataImporter $importer,
        DseCalendar $calendar,
        DailySignalBuilder $signalBuilder,
    ): void {
        $reports = $discovery->discover();

        if ($reports === []) {
            Log::info('DSE import: no reports discovered for daily run.');

            return;
        }

        // Most recent trading date first.
        usort($reports, fn ($a, $b) => $b['date']->timestamp <=> $a['date']->timestamp);
        $latest = $reports[0];

        if (! $calendar->isTradingDay($latest['date'])) {
            Log::info('DSE import: latest report date is not a trading day; skipping.', [
                'date' => $latest['date']->format('Y-m-d'),
            ]);

            return;
        }

        $alreadyStored = TickerDailyPrice::query()
            ->whereDate('trading_date', $latest['date']->format('Y-m-d'))
            ->exists();

        if ($alreadyStored) {
            Log::debug('DSE import: latest report already stored; skipping.', [
                'date' => $latest['date']->format('Y-m-d'),
            ]);

            return;
        }

        // This is the latest trading day, so refresh current_price too - the
        // live DSE price feed is currently unavailable.
        $result = $importer->import($latest['date'], $latest['url'], updateCurrentPrice: true);

        // Refresh the persisted condition snapshot so analysis/outcome data
        // stays current with the new day.
        $signalsBuilt = $signalBuilder->buildAll();

        Log::info('DSE import: daily import completed.', $result + ['signals_built' => $signalsBuilt]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('DSE import: daily job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
