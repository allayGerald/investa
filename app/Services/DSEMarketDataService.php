<?php

namespace App\Services;


use App\Models\Ticker;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DSEMarketDataService
{

    public function fetchAndUpdatePrices(): array
    {
        if ( ! $this->isMarketDay()) {
            Log::info('DSE: Skipping price update - not a trading day');
            return ['status' => 'skipped', 'reason' => 'not_trading_day'];
        }

        if ( ! $this->isMarketHours()) {
            Log::info('DSE: Skipping price update - outside market hours');
            return ['status' => 'skipped', 'reason' => 'outside_market_hours'];
        }

        try {
            $marketData = $this->fetchMarketData();

            $updatedCount = $this->updateStockPrices($marketData);

            Log::info("DSE: Updated {$updatedCount} stock prices");

            return [
                'status'        => 'success',
                'updated_count' => $updatedCount,
                'total_fetched' => count($marketData)
            ];

        } catch (ConnectionException $e) {
            Log::error('DSE: Connection failed - '.$e->getMessage());
            return ['status' => 'error', 'reason' => 'connection_failed'];

        } catch (RequestException $e) {
            Log::error('DSE: Request failed - '.$e->getMessage());
            return ['status' => 'error', 'reason' => 'request_failed'];

        } catch (\Exception $e) {
            Log::error('DSE: Unexpected error - '.$e->getMessage());
            return ['status' => 'error', 'reason' => 'unexpected_error'];
        }
    }

    private function fetchMarketData(): array
    {
        $endpoint = config('services.dse.stock_market_data_url');

        if ( ! $endpoint) {
            throw new \InvalidArgumentException('DSE_STOCK_MARKET_DATA_URL not configured');
        }

        $response = Http::timeout(30)->get($endpoint);

        if ( ! $response->successful()) {
            throw new RequestException($response);
        }

        return $response->json();
    }

    private function updateStockPrices(array $marketData): int
    {
        $updatedCount = 0;

        foreach ($marketData as $stockData) {
            try {
                $symbol = $stockData['company']['symbol'] ?? null;

                if ( ! $symbol) {
                    continue;
                }

                $ticker = Ticker::where('symbol', $symbol)->first();

                if ( ! $ticker) {
                    Log::warning("DSE: Ticker not found for symbol: {$symbol}");
                    continue;
                }

                $currentPrice = $this->calculateCurrentPrice($stockData);

                if ($currentPrice <= 0) {
                    Log::warning("DSE: Invalid price for {$symbol}");
                    continue;
                }

                $ticker->update(['current_price' => $currentPrice]);
                $updatedCount++;

            } catch (\Exception $e) {
                Log::warning("DSE: Failed to update {$symbol}: ".$e->getMessage());
                continue;
            }
        }

        return $updatedCount;
    }

    private function calculateCurrentPrice(array $stockData): float
    {
        $openingPrice = $stockData['openingPrice'] ?? 0;
        $change = $stockData['change'] ?? 0;
        $marketPrice = $stockData['marketPrice'] ?? 0;
        $bestBidPrice = $stockData['bestBidPrice'] ?? 0;

        if ($openingPrice > 0 && isset($stockData['change'])) {
            return $openingPrice + $change;
        }

        if ($marketPrice > 0) {
            return $marketPrice;
        }

        return $bestBidPrice;
    }

    private function isMarketDay(): bool
    {
        $now = Carbon::now();

        if ($now->isWeekend()) {
            return false;
        }

        return ! $this->isTanzanianPublicHoliday($now);
    }

    private function isMarketHours(): bool
    {
        $now = Carbon::now();
        $marketOpen = Carbon::createFromTimeString(config('services.dse.market_open_time'));
        $marketClose = Carbon::createFromTimeString(config('services.dse.market_close_time'));

        return $now->between($marketOpen, $marketClose);
    }

    private function isTanzanianPublicHoliday(Carbon $date): bool
    {
        $year = $date->year;
        $holidays = $this->getTanzanianHolidays($year);

        return in_array($date->format('Y-m-d'), $holidays);
    }

    private function getTanzanianHolidays(int $year): array
    {
        $holidays = [
            "{$year}-01-01", // New Year's Day
            "{$year}-01-12", // Zanzibar Revolution Day
            "{$year}-04-26", // Union Day
            "{$year}-05-01", // Labour Day
            "{$year}-07-07", // Saba Saba Day
            "{$year}-08-08", // Nane Nane Day
            "{$year}-12-09", // Independence Day
            "{$year}-12-25", // Christmas Day
            "{$year}-12-26", // Boxing Day
        ];

        $easter = Carbon::createFromTimestamp(easter_date($year));
        $holidays[] = $easter->subDays(2)->format('Y-m-d'); // Good Friday
        $holidays[] = $easter->addDay()->format('Y-m-d');   // Easter Monday

        return $holidays;
    }

    public function getMarketStatus(): array
    {
        $now = Carbon::now();

        return [
            'is_market_day'   => $this->isMarketDay(),
            'is_market_hours' => $this->isMarketHours(),
            'current_time'    => $now->format('Y-m-d H:i:s T'),
            'market_open'     => config('services.dse.market_open_time'),
            'market_close'    => config('services.dse.market_close_time'),
            'timezone'        => config('app.timezone'),
        ];
    }
}
