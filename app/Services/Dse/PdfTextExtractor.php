<?php

namespace App\Services\Dse;

/**
 * Extracts plain text from the raw bytes of a DSE daily report document.
 *
 * Abstracted behind an interface so the underlying source format can be swapped
 * without touching the report parser. The DSE report endpoint currently serves
 * pdf2htmlEX HTML (see Pdf2HtmlReportExtractor); a true-PDF extractor
 * (SmalotPdfTextExtractor) is retained for other/future sources.
 */
interface PdfTextExtractor
{
    public function extract(string $bytes): string;
}
