<?php

namespace App\Console\Commands;

use App\Models\Ticker;
use App\Services\Analysis\DailySignalBuilder;
use Illuminate\Console\Command;

class BuildTickerSignals extends Command
{
    protected $signature = 'signals:build
                            {--ticker= : Limit to a single ticker symbol}';

    protected $description = 'Build/refresh the persisted daily condition snapshot (ticker_daily_signals) from price history';

    public function handle(DailySignalBuilder $builder): int
    {
        $symbol = $this->option('ticker');

        if ($symbol) {
            $ticker = Ticker::where('symbol', $symbol)->first();

            if (! $ticker) {
                $this->error("Ticker {$symbol} not found.");

                return self::FAILURE;
            }

            $count = $builder->build($ticker);
            $this->info("Built {$count} signal day(s) for {$symbol}.");

            return self::SUCCESS;
        }

        $count = $builder->buildAll();
        $this->info("Built {$count} signal day(s) across all tickers.");

        return self::SUCCESS;
    }
}
