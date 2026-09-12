<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use PDO;
use Exception;

class ExtractDseLinks extends Command
{
    protected $signature = 'dse:extract-links
                            {--profile=Default : Brave profile directory name}
                            {--update-prices : Pass --update-prices flag to dse:import}
                            {--dry-run : Print matched links and dates without triggering dse:import}';

    protected $description = 'Extract dse.co.tz links from Brave history and feed them directly into dse:import';

    public function handle(): int
    {
        $profile = $this->option('profile');
        $historyPath = $this->getBraveHistoryPathMac($profile);

        if (! file_exists($historyPath)) {
            $this->error("Brave History file not found at: {$historyPath}");

            return self::FAILURE;
        }

        $tempDb = storage_path('app/temp_brave_history.sqlite');
        copy($historyPath, $tempDb);

        try {
            $pdo = new PDO("sqlite:{$tempDb}");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // July 1, 2026 23:59:59 EAT cutoff timestamp
            $cutoffTimestamp = 13426828799000000;

            $query = "
                SELECT DISTINCT
                    urls.url,
                    datetime((visits.visit_time/1000000)-11644473600, 'unixepoch', 'localtime') AS visit_time
                FROM urls
                INNER JOIN visits ON urls.id = visits.url
                WHERE urls.url LIKE '%dse.co.tz/get/%'
                  AND visits.visit_time < :cutoff_time
                ORDER BY visits.visit_time ASC
            ";

            $stmt = $pdo->prepare($query);
            $stmt->execute([':cutoff_time' => $cutoffTimestamp]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($results)) {
                $this->info("No matching URLs found.");

                return self::SUCCESS;
            }

            $count = count($results);
            $this->info("Found {$count} matching link(s). Processing...\n");

            $dryRun = (bool) $this->option('dry-run');
            $updatePrices = (bool) $this->option('update-prices');

            foreach ($results as $row) {
                $url = $row['url'];
                $dateFormatted = Carbon::parse($row['visit_time'])->format('Y-m-d');

                $this->line("Processing: Date: {$dateFormatted} | URL: {$url}");

                if ($dryRun) {
                    continue;
                }

                // Prepare options for dse:import command
                $importOptions = [
                    '--url' => $url,
                    '--date' => $dateFormatted,
                ];

                if ($updatePrices) {
                    $importOptions['--update-prices'] = true;
                }

                // Call dse:import directly and output its terminal output
                $exitCode = Artisan::call('dse:import', $importOptions, $this->output);

                if ($exitCode !== self::SUCCESS) {
                    Log::warning("dse:import failed for {$url} on {$dateFormatted}");
                }
            }

            $this->info("\nProcessing complete.");

        } catch (Exception $e) {
            $this->error("Error reading database: " . $e->getMessage());
            Log::error("DSE Link Pipe Failed: " . $e->getMessage());

            return self::FAILURE;
        } finally {
            if (file_exists($tempDb)) {
                unlink($tempDb);
            }
        }

        return self::SUCCESS;
    }

    private function getBraveHistoryPathMac(string $profile): string
    {
        $home = $_SERVER['HOME'] ?? exec('echo ~');

        return "{$home}/Library/Application Support/BraveSoftware/Brave-Browser/{$profile}/History";
    }
}
