<?php

namespace App\Console\Commands;

use App\Services\DSEMarketDataService;
use Illuminate\Console\Command;

class UpdateDSEPrices extends Command
{
    protected $signature = 'dse:update-prices 
                            {--force : Force update even outside market hours}
                            {--status : Show current market status}';

    protected $description = 'Update stock prices from DSE market data';

    public function handle(DSEMarketDataService $dseService): int
    {
        if ($this->option('status')) {
            $status = $dseService->getMarketStatus();
            
            $this->info('DSE Market Status:');
            $this->table(
                ['Property', 'Value'],
                [
                    ['Current Time', $status['current_time']],
                    ['Market Day', $status['is_market_day'] ? 'Yes' : 'No'],
                    ['Market Hours', $status['is_market_hours'] ? 'Yes' : 'No'],
                    ['Market Open', $status['market_open']],
                    ['Market Close', $status['market_close']],
                    ['Timezone', $status['timezone']],
                ]
            );
            
            return Command::SUCCESS;
        }

        $this->info('Updating DSE stock prices...');
        
        if ($this->option('force')) {
            $this->warn('Forcing update outside normal market conditions');
        }

        $result = $this->option('force') 
            ? $this->forceUpdate($dseService)
            : $dseService->fetchAndUpdatePrices();

        return $this->handleResult($result);
    }

    private function forceUpdate(DSEMarketDataService $dseService): array
    {
        try {
            $marketData = $this->callPrivateMethod($dseService, 'fetchMarketData');
            $updatedCount = $this->callPrivateMethod($dseService, 'updateStockPrices', [$marketData]);
            
            return [
                'status' => 'success',
                'updated_count' => $updatedCount,
                'total_fetched' => count($marketData)
            ];
            
        } catch (\Exception $e) {
            return ['status' => 'error', 'reason' => $e->getMessage()];
        }
    }

    private function callPrivateMethod($object, $method, $args = [])
    {
        $reflection = new \ReflectionClass($object);
        $method = $reflection->getMethod($method);
        $method->setAccessible(true);
        
        return $method->invokeArgs($object, $args);
    }

    private function handleResult(array $result): int
    {
        switch ($result['status']) {
            case 'success':
                $this->info("✅ Successfully updated {$result['updated_count']} stock prices");
                $this->line("   Total fetched: {$result['total_fetched']}");
                return Command::SUCCESS;

            case 'skipped':
                $this->warn("⏭️  Update skipped: {$result['reason']}");
                $this->line('   Use --force to override market conditions');
                return Command::SUCCESS;

            case 'error':
                $this->error("❌ Update failed: {$result['reason']}");
                return Command::FAILURE;

            default:
                $this->error('❌ Unknown result status');
                return Command::FAILURE;
        }
    }
}
