<?php

namespace App\Console\Commands;

use App\Services\Dse\DseMarketDataImporter;
use App\Services\Dse\DseReportDiscoveryService;
use App\Services\Dse\Exceptions\DseReportDownloadException;
use App\Services\Dse\Exceptions\DseReportParseException;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportDseDailyReports extends Command
{
    protected $signature = 'dse:import
                            {--from= : Start date (Y-m-d) of the backfill range}
                            {--to= : End date (Y-m-d) of the backfill range}
                            {--url= : Import a single explicit report URL (requires --date)}
                            {--date= : Trading date (Y-m-d) for --url}
                            {--update-prices : Update tickers.current_price from the latest report closing price}';

    protected $description = 'Import historical DSE daily equity prices from the published daily reports';

    public function handle(
        DseReportDiscoveryService $discovery,
        DseMarketDataImporter $importer,
    ): int {
        if ($this->option('url')) {
            return $this->importSingleUrl($importer);
        }

        $from = $this->option('from') ? Carbon::parse($this->option('from')) : null;
        $to = $this->option('to') ? Carbon::parse($this->option('to')) : null;

        $reports = $discovery->discover($from, $to);

        if ($reports === []) {
            $this->warn('No DSE reports found for the requested criteria.');

            return self::SUCCESS;
        }

        $this->info(sprintf('Discovered %d report(s). Importing...', count($reports)));

        // When refreshing current price, only the most recent report in the
        // batch should set it, so backfill never overwrites it with old data.
        $updatePrices = (bool) $this->option('update-prices');
        $latestTimestamp = $updatePrices
            ? max(array_map(fn ($r) => $r['date']->timestamp, $reports))
            : null;

        $summaries = [];
        $failures = 0;

        foreach ($reports as $report) {
            $date = $report['date']->format('Y-m-d');

            try {
                $result = $importer->import(
                    $report['date'],
                    $report['url'],
                    $updatePrices && $report['date']->timestamp === $latestTimestamp,
                );
                $summaries[] = [
                    $result['date'],
                    $result['imported'],
                    $result['updated'],
                    count($result['unknown_tickers']),
                    count($result['anomalies']),
                ];
            } catch (DseReportDownloadException|DseReportParseException $e) {
                $failures++;
                $this->error("  {$date}: {$e->getMessage()}");
                Log::error('DSE import: report failed', ['date' => $date, 'error' => $e->getMessage()]);
                // Continue with remaining dates.
            }
        }

        if ($summaries !== []) {
            $this->table(
                ['Date', 'Imported', 'Updated', 'Unknown', 'Anomalies'],
                $summaries,
            );

            // Refresh the persisted condition snapshot for the new history.
            $built = app(\App\Services\Analysis\DailySignalBuilder::class)->buildAll();
            $this->info("Built {$built} signal day(s).");
        }

        $this->info(sprintf('Done. %d succeeded, %d failed.', count($summaries), $failures));

        return $failures > 0 && $summaries === [] ? self::FAILURE : self::SUCCESS;
    }

    private function importSingleUrl(DseMarketDataImporter $importer): int
    {
        $date = $this->option('date');

        if (! $date) {
            $this->error('--url requires --date=Y-m-d');

            return self::FAILURE;
        }

        try {
            $result = $importer->import(
                Carbon::parse($date),
                (string) $this->option('url'),
                (bool) $this->option('update-prices'),
            );
        } catch (DseReportDownloadException|DseReportParseException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Date', 'Imported', 'Updated', 'Unknown', 'Anomalies'],
            [[
                $result['date'],
                $result['imported'],
                $result['updated'],
                count($result['unknown_tickers']),
                count($result['anomalies']),
            ]],
        );

        if ($result['unknown_tickers'] !== []) {
            $this->warn('Unknown tickers: '.implode(', ', $result['unknown_tickers']));
        }

        return self::SUCCESS;
    }
}
