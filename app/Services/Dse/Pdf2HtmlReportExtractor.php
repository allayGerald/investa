<?php

namespace App\Services\Dse;

/**
 * Extracts text from a DSE daily report served as pdf2htmlEX HTML.
 *
 * The DSE "get/daily/report/{token}" endpoint does not return a raw PDF - it
 * returns an HTML rendering produced by pdf2htmlEX, where every glyph run is an
 * absolutely-positioned <div class="t ...">…</div>. Fortunately these text
 * divs appear in natural reading order in the DOM, so we can recover the
 * report text by extracting each one in order.
 *
 * Two pdf2htmlEX quirks are handled here:
 *   1. A single numeric value may be split across glyph runs with stray spaces
 *      (e.g. "948,656 ,030", "1 14.95"). Numeric cells are therefore collapsed
 *      to remove internal whitespace so each number stays a single token.
 *   2. Each cell is emitted on its own line so the parser can rebuild rows and
 *      narrative sentences from the ordered token stream.
 */
class Pdf2HtmlReportExtractor implements PdfTextExtractor
{
    public function extract(string $bytes): string
    {
        if (! preg_match_all('/<div class="t[^"]*">(.*?)<\/div>/s', $bytes, $matches)) {
            // Not the expected pdf2htmlEX structure - degrade gracefully so a
            // format change surfaces as a parse error rather than silent loss.
            return trim(preg_replace('/\s+/', ' ', strip_tags($bytes)) ?? '');
        }

        $cells = [];

        foreach ($matches[1] as $raw) {
            $cell = $this->cleanCell($raw);

            if ($cell === '') {
                continue;
            }

            $cells[] = $this->isNumericCell($cell)
                ? preg_replace('/\s+/', '', $cell)
                : $cell;
        }

        return implode("\n", $cells);
    }

    private function cleanCell(string $raw): string
    {
        $text = strip_tags($raw);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    /**
     * A cell that contains only digits, separators and (stray) whitespace,
     * e.g. "948,656 ,030" or "6,999 . 73".
     */
    private function isNumericCell(string $cell): bool
    {
        return (bool) preg_match('/^\d[\d.,\s]*$/', $cell);
    }
}
