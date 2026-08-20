<?php

namespace App\Services\Dse;

use App\Services\Dse\Exceptions\DseReportParseException;
use Carbon\CarbonInterface;

/**
 * Extracts equity daily prices from a DSE daily report's extracted text.
 *
 * The report is a pdf2htmlEX rendering, so column headers and section titles
 * are unreliable (glyphs are split across positioned spans). Instead of relying
 * on markers, the parser detects equity rows *structurally*: a ticker symbol
 * token immediately followed by exactly the expected number of numeric tokens.
 * The extractor guarantees each value is a single whitespace-free token, so the
 * ordered token stream can be scanned directly.
 *
 * Non-equity tables (ETF/bond) may also match the structural pattern; their
 * symbols simply won't map to a known ticker and are filtered downstream.
 */
class DseEquityReportParser
{
    /**
     * Numeric columns per equity row, in DOM reading order:
     *   opening, closing, high, low, turnover, deals, volume, market cap,
     *   outstanding bids, outstanding offers.
     *
     * (Note: this reading order differs from the visual column order on the
     * page.) Market cap is printed in TZS billions and scaled to absolute TZS.
     *
     * Block trade volume is NOT a table column - it is derived from the
     * narrative "Block Trade Pre-arranged Market board" sentence.
     */
    private const EXPECTED_COLUMNS = 10;

    /** Market cap is reported in billions of TZS. */
    private const MARKET_CAP_SCALE = 1_000_000_000;

    private const SYMBOL_PATTERN = '/^[A-Z][A-Z0-9]{1,9}$/';

    /**
     * Parse the report text into equity rows.
     *
     * @return array{rows: array<int, EquityPriceData>, anomalies: array<int, string>}
     *
     * @throws DseReportParseException when no equity rows can be located.
     */
    public function parse(string $reportText, CarbonInterface $tradingDate): array
    {
        $tokens = preg_split('/\s+/', trim($reportText)) ?: [];

        // Block trade volumes come from a narrative sentence whose words/digits
        // may be split by stray spaces; matching against a whitespace-stripped
        // copy of the text is robust to that.
        $blockTradeVolumes = $this->parseBlockTradeVolumes($reportText);

        $rows = [];
        $count = count($tokens);
        $i = 0;

        while ($i < $count) {
            $row = $this->tryParseRowAt($tokens, $i, $tradingDate, $blockTradeVolumes);

            if ($row !== null) {
                $rows[] = $row;
                $i += self::EXPECTED_COLUMNS + 1; // consume symbol + its columns

                continue;
            }

            $i++;
        }

        if ($rows === []) {
            throw new DseReportParseException(
                'No equity rows could be located; report format may have changed.'
            );
        }

        return ['rows' => $rows, 'anomalies' => []];
    }

    /**
     * Attempt to read an equity row starting at $index: a symbol token followed
     * by exactly EXPECTED_COLUMNS numeric (or dash) tokens.
     *
     * @param array<int, string> $tokens
     * @param array<string, int> $blockTradeVolumes
     */
    private function tryParseRowAt(
        array $tokens,
        int $index,
        CarbonInterface $tradingDate,
        array $blockTradeVolumes,
    ): ?EquityPriceData {
        if (! preg_match(self::SYMBOL_PATTERN, $tokens[$index] ?? '')) {
            return null;
        }

        if ($index + self::EXPECTED_COLUMNS >= count($tokens)) {
            return null;
        }

        $values = [];
        for ($k = 1; $k <= self::EXPECTED_COLUMNS; $k++) {
            $token = $tokens[$index + $k];

            if ($token === '-' || $token === '--') {
                $values[] = null;

                continue;
            }

            if (! $this->isNumeric($token)) {
                return null; // not a data row
            }

            $values[] = $this->toNumber($token);
        }

        $symbol = $tokens[$index];

        return new EquityPriceData(
            symbol: $symbol,
            tradingDate: $tradingDate,
            openingPrice: $values[0],
            closingPrice: $values[1],
            high: $values[2],
            low: $values[3],
            turnover: $values[4],
            deals: $this->asInt($values[5]),
            volume: $this->asInt($values[6]),
            marketCap: $values[7] === null ? null : $values[7] * self::MARKET_CAP_SCALE,
            outstandingBids: $this->asInt($values[8]),
            outstandingOffers: $this->asInt($values[9]),
            // Absence of a block trade for this symbol means zero block volume.
            blockTradeVolume: $blockTradeVolumes[strtoupper($symbol)] ?? 0,
        );
    }

    /**
     * Extract per-symbol block trade volumes from the narrative, e.g.:
     *
     *   "On the Block Trade Pre-arranged Market board, NMB counter traded a
     *    block of 55,947 shares; TCCL counter traded a block of 200,000 ..."
     *
     * pdf2htmlEX may split words/numbers with stray spaces ("coun ter",
     * "2 29,222"), so matching is done against a whitespace-stripped copy of the
     * text. Matching is case-sensitive so the uppercase symbol does not consume
     * the lowercase "counter". Empty when the section is absent (no block trades).
     *
     * @return array<string, int> symbol => block shares
     */
    private function parseBlockTradeVolumes(string $text): array
    {
        $compact = preg_replace('/\s+/', '', $text) ?? '';
        $pattern = '/([A-Z][A-Z0-9]{1,9})countertradedablockof([\d,]+)shares/';

        if (! preg_match_all($pattern, $compact, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $volumes = [];
        foreach ($matches as $match) {
            $symbol = strtoupper($match[1]);
            $volumes[$symbol] = ($volumes[$symbol] ?? 0) + (int) str_replace(',', '', $match[2]);
        }

        return $volumes;
    }

    private function isNumeric(string $token): bool
    {
        return (bool) preg_match('/^\d{1,3}(?:,\d{3})*(?:\.\d+)?$|^\d+(?:\.\d+)?$/', $token);
    }

    private function toNumber(string $token): float
    {
        return (float) str_replace(',', '', $token);
    }

    private function asInt(?float $value): ?int
    {
        return $value === null ? null : (int) round($value);
    }
}
