<?php

namespace Tests\Unit;

use App\Services\Dse\Pdf2HtmlReportExtractor;
use PHPUnit\Framework\TestCase;

class Pdf2HtmlReportExtractorTest extends TestCase
{
    private Pdf2HtmlReportExtractor $extractor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extractor = new Pdf2HtmlReportExtractor();
    }

    public function test_extracts_text_divs_in_reading_order(): void
    {
        $html = '<html><body>'
            .'<div class="t m0 x0 h1 y1 ff1">CRDB<span class="ls0"> </span></div>'
            .'<div class="t m0 x1 h1 y1 ff1"> <span class="_ _4"> </span>2,690</div>'
            .'<div class="t m0 x2 h1 y1 ff1">2,680</div>'
            .'</body></html>';

        $lines = explode("\n", $this->extractor->extract($html));

        $this->assertSame(['CRDB', '2,690', '2,680'], $lines);
    }

    public function test_collapses_stray_spaces_inside_numeric_cells(): void
    {
        // pdf2htmlEX often splits digits of a single number across glyph runs.
        $html = '<div class="t m0 x0 h1 y1">948,656 <span class="_ _0"></span>,030</div>'
            .'<div class="t m0 x1 h1 y1">1 14.95</div>'
            .'<div class="t m0 x2 h1 y1">6,999 . 73</div>';

        $lines = explode("\n", $this->extractor->extract($html));

        $this->assertSame(['948,656,030', '114.95', '6,999.73'], $lines);
    }

    public function test_preserves_spaces_within_narrative_cells(): void
    {
        $html = '<div class="t m0 x0 h1 y1">counter traded a block of</div>';

        $this->assertSame('counter traded a block of', $this->extractor->extract($html));
    }

    public function test_falls_back_to_stripped_text_for_unexpected_markup(): void
    {
        $html = '<html><body><p>Not a pdf2htmlEX document</p></body></html>';

        $this->assertSame('Not a pdf2htmlEX document', $this->extractor->extract($html));
    }
}
