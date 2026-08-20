<?php

namespace App\Services\Dse;

use App\Services\Dse\Exceptions\DseReportParseException;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Pure-PHP PDF text extraction backed by smalot/pdfparser.
 *
 * Requires no system binaries, which keeps CI and deployment simple.
 */
class SmalotPdfTextExtractor implements PdfTextExtractor
{
    public function __construct(private readonly Parser $parser = new Parser()) {}

    public function extract(string $bytes): string
    {
        try {
            return $this->parser->parseContent($bytes)->getText();
        } catch (Throwable $e) {
            throw new DseReportParseException(
                'Failed to extract text from DSE report PDF: '.$e->getMessage(),
                previous: $e,
            );
        }
    }
}
