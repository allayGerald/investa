<?php

namespace App\Services\Dse;

use App\Models\Ticker;
use App\Models\TickerDailyPrice;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates ingestion of a single DSE daily report:
 * download -> extract text -> parse -> map tickers -> persist.
 *
 * Persistence is idempotent (updateOrCreate on the unique
 * ticker_id + trading_date) and wrapped in a transaction so a parse/map
 * failure never leaves partial data for a report.
 */
class DseMarketDataImporter
{
    public function __construct(
        private readonly DseReportDownloader $downloader,
        private readonly PdfTextExtractor $extractor,
        private readonly DseEquityReportParser $parser,
    ) {}

    /**
     * Import a single report given its trading date and URL.
     *
     * When $updateCurrentPrice is true, each known ticker's current_price is
     * also refreshed from the report's closing price. This is intended for the
     * latest trading day only (e.g. the daily job) - not historical backfill.
     *
     * @return array{
     *     date: string,
     *     imported: int,
     *     updated: int,
     *     current_prices_updated: int,
     *     unknown_tickers: array<int, string>,
     *     anomalies: array<int, string>
     * }
     */
    public function import(CarbonInterface $tradingDate, string $url, bool $updateCurrentPrice = false): array
    {
        $bytes = $this->downloader->download($url);
        $text = $this->extractor->extract($bytes);
        $result = $this->parser->parse($text, $tradingDate);

        /** @var array<int, EquityPriceData> $rows */
        $rows = $result['rows'];
        $anomalies = $result['anomalies'];

        // Resolve tickers up-front (single query) and separate unknown symbols.
        $symbols = array_map(fn (EquityPriceData $r) => $r->symbol, $rows);
        $tickers = Ticker::query()
            ->whereIn('symbol', $symbols)
            ->get()
            ->keyBy(fn (Ticker $t) => strtoupper($t->symbol));

        $unknownTickers = [];
        $imported = 0;
        $updated = 0;
        $currentPricesUpdated = 0;

        DB::transaction(function () use ($rows, $tickers, $updateCurrentPrice, &$unknownTickers, &$imported, &$updated, &$currentPricesUpdated): void {
            foreach ($rows as $row) {
                $ticker = $tickers->get(strtoupper($row->symbol));

                if ($ticker === null) {
                    $unknownTickers[] = $row->symbol;

                    continue;
                }

                $record = TickerDailyPrice::updateOrCreate(
                    ['ticker_id' => $ticker->id, 'trading_date' => $row->tradingDate->format('Y-m-d')],
                    $row->toAttributes(),
                );

                $record->wasRecentlyCreated ? $imported++ : $updated++;

                if ($updateCurrentPrice && $row->closingPrice !== null && $row->closingPrice > 0) {
                    $ticker->update(['current_price' => $row->closingPrice]);
                    $currentPricesUpdated++;
                }
            }
        });

        $unknownTickers = array_values(array_unique($unknownTickers));

        if ($unknownTickers !== []) {
            Log::warning('DSE import: unknown tickers encountered', [
                'date' => $tradingDate->format('Y-m-d'),
                'symbols' => $unknownTickers,
            ]);
        }

        if ($anomalies !== []) {
            Log::warning('DSE import: row anomalies encountered', [
                'date' => $tradingDate->format('Y-m-d'),
                'anomalies' => $anomalies,
            ]);
        }

        return [
            'date' => $tradingDate->format('Y-m-d'),
            'imported' => $imported,
            'updated' => $updated,
            'current_prices_updated' => $currentPricesUpdated,
            'unknown_tickers' => $unknownTickers,
            'anomalies' => $anomalies,
        ];
    }
}
