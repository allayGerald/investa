<?php

namespace Tests\Unit;

use App\Services\Dse\DseEquityReportParser;
use App\Services\Dse\Exceptions\DseReportParseException;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class DseEquityReportParserTest extends TestCase
{
    private DseEquityReportParser $parser;
    private Carbon $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new DseEquityReportParser();
        $this->date = Carbon::parse('2026-08-18');
    }

    /**
     * Build report text the way the extractor emits it: one token/cell per
     * line. Equity column order (DOM reading order):
     * open, close, high, low, turnover, deals, volume, marketCap, bids, offers.
     */
    private function report(string $equityRows, string $narrative = ''): string
    {
        $rowTokens = implode("\n", preg_split('/\s+/', trim($equityRows)));

        return trim($narrative)."\n".$rowTokens;
    }

    public function test_parses_a_normal_row_with_correct_column_order(): void
    {
        $text = $this->report('AFRIPRISE 620 625 625 620 20,992,075 139 33,684 91.27 7,157 49,790');

        $result = $this->parser->parse($text, $this->date);
        $rows = $result['rows'];

        $this->assertCount(1, $rows);
        $row = $rows[0];

        $this->assertSame('AFRIPRISE', $row->symbol);
        $this->assertSame(620.0, $row->openingPrice);
        $this->assertSame(625.0, $row->closingPrice);
        $this->assertSame(625.0, $row->high);
        $this->assertSame(620.0, $row->low);
        $this->assertSame(20992075.0, $row->turnover);
        $this->assertSame(139, $row->deals);
        $this->assertSame(33684, $row->volume);
        // Market cap scaled from billions to absolute TZS.
        $this->assertSame(91_270_000_000.0, $row->marketCap);
        $this->assertSame(7157, $row->outstandingBids);
        $this->assertSame(49790, $row->outstandingOffers);
        $this->assertSame(0, $row->blockTradeVolume);
    }

    public function test_handles_zero_activity_rows(): void
    {
        $text = $this->report('EABL 265 265 0 0 0 0 0 4,396.71 47 0');

        $row = $this->parser->parse($text, $this->date)['rows'][0];

        $this->assertSame(0, $row->volume);
        $this->assertSame(0, $row->deals);
        $this->assertSame(0.0, $row->turnover);
    }

    public function test_parses_comma_separated_and_decimal_numbers(): void
    {
        $text = $this->report('CRDB 2,690 2,680 2,710 2,660 948,656,030 1,373 353,959 6,999.73 125,541 167,673');

        $row = $this->parser->parse($text, $this->date)['rows'][0];

        $this->assertSame(2690.0, $row->openingPrice);
        $this->assertSame(948656030.0, $row->turnover);
        $this->assertSame(1373, $row->deals);
        $this->assertSame(353959, $row->volume);
        $this->assertSame(6_999_730_000_000.0, $row->marketCap);
        $this->assertSame(125541, $row->outstandingBids);
        $this->assertSame(167673, $row->outstandingOffers);
    }

    public function test_ignores_narrative_and_only_parses_data_rows(): void
    {
        // A symbol followed by words (narrative) must not be treated as a row.
        $narrative = 'On the Normal Board, DCB counter had 295,266 shares traded '
            .'at a weighted average price of TZS 600 per share in 293 deal(s).';
        $text = $this->report('DCB 530 600 605 530 177,504,790 293 295,266 114.95 51,758 0', $narrative);

        $result = $this->parser->parse($text, $this->date);

        $this->assertCount(1, $result['rows']);
        $this->assertSame('DCB', $result['rows'][0]->symbol);
        $this->assertSame(295266, $result['rows'][0]->volume);
    }

    public function test_derives_block_trade_volume_tolerating_split_glyphs(): void
    {
        // pdf2htmlEX may split words/numbers with stray spaces.
        $narrative = 'On the Block Trade Pre -arrange d Market board, '
            .'NICO coun ter traded a block of 2 29,222 shares.';
        $text = $this->report('NICO 3,990 4,020 4,100 3,990 1,020,259,610 111 260,628 247.81 5,190 21,607', $narrative);

        $row = $this->parser->parse($text, $this->date)['rows'][0];

        $this->assertSame(229222, $row->blockTradeVolume);
        // Normal board volume = total - block.
        $this->assertSame(260628 - 229222, $row->normalBoardVolume());
    }

    public function test_block_trade_volume_is_zero_when_section_absent(): void
    {
        $text = $this->report('NMB 17,710 17,700 18,000 17,680 4,309,969,950 777 243,505 8,850.00 13,016 82,907');

        $row = $this->parser->parse($text, $this->date)['rows'][0];

        $this->assertSame(0, $row->blockTradeVolume);
    }

    public function test_parses_multiple_consecutive_rows(): void
    {
        $text = $this->report(
            'AFRIPRISE 620 625 625 620 20,992,075 139 33,684 91.27 7,157 49,790 '
            .'CRDB 2,690 2,680 2,710 2,660 948,656,030 1,373 353,959 6,999.73 125,541 167,673'
        );

        $rows = $this->parser->parse($text, $this->date)['rows'];

        $this->assertCount(2, $rows);
        $this->assertSame('AFRIPRISE', $rows[0]->symbol);
        $this->assertSame('CRDB', $rows[1]->symbol);
    }

    public function test_throws_when_no_rows_found(): void
    {
        $this->expectException(DseReportParseException::class);

        $this->parser->parse("SOME UNRELATED REPORT\nNo data here.", $this->date);
    }
}
