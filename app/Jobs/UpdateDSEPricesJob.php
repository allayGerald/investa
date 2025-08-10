<?php

namespace App\Jobs;

use App\Services\DSEMarketDataService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UpdateDSEPricesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $tries = 3;
    public $backoff = [60, 180, 300];

    public function handle(DSEMarketDataService $dseService): void
    {
        Log::info('DSE: Starting price update job');
        
        $result = $dseService->fetchAndUpdatePrices();
        
        if ($result['status'] === 'success') {
            Log::info("DSE: Price update completed - {$result['updated_count']} stocks updated");
        } elseif ($result['status'] === 'skipped') {
            Log::debug("DSE: Price update skipped - {$result['reason']}");
        } else {
            Log::error("DSE: Price update failed - {$result['reason']}");
            throw new \Exception("DSE price update failed: {$result['reason']}");
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('DSE: Price update job failed after all retries', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
