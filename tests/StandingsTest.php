<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckOptions;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckRunner;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\ServedCopy;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\StandingsCsv;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\BulkList;

/** Season standings: the CSV reader, the page built from it, and the checks. Names are made up. */
final class StandingsTest extends TestCase
{
    private const TWO_FLEETS = "Alpha fleet\nRank,Skipper,Points,\n1,Pat Example,1200,\n2,Sam Sample,900,\n,,,\nBeta fleet\nRank,Skipper,Points\n1,\"Doe, Jo\",50\n";

    public function testBlankLinesSeparateTablesAndSingleCellsAreHeadings(): void
    {
        $tables = StandingsCsv::parse(self::TWO_FLEETS);

        $this->assertCount(2, $tables);
        $this->assertSame(['Alpha fleet'], $tables[0]['headings']);
        $this->assertSame(['Rank', 'Skipper', 'Points'], $tables[0]['columns']);
        $this->assertSame(['2', 'Sam Sample', '900'], $tables[0]['rows'][1]);
        $this->assertSame(['1', 'Doe, Jo', '50'], $tables[1]['rows'][0]);
    }

    public function testHeadingsSetApartByABlankLineStayWithTheNextTable(): void
    {
        $tables = StandingsCsv::parse("Season 2027\n\nAlpha fleet\n\nRank,Skipper\n1,Pat Example\n");

        $this->assertCount(1, $tables);
        $this->assertSame(['Season 2027', 'Alpha fleet'], $tables[0]['headings']);
    }

    public function testColumnsEmptyInAWholeTableAreDropped(): void
    {
        $tables = StandingsCsv::parse(",Skipper,,Points\n,Pat Example,,10\n");

        $this->assertSame(['Skipper', 'Points'], $tables[0]['columns']);
        $this->assertSame(['Pat Example', '10'], $tables[0]['rows'][0]);
    }

    public function testSemicolonsAndWindows1252(): void
    {
        $bytes  = "Alpha fleet\r\nSkipper;Points\r\nRen\xE9 Sample;10\r\n";
        $tables = StandingsCsv::parse($bytes);

        $this->assertSame('windows-1252', StandingsCsv::charset($bytes));
        $this->assertSame(['Ren' . "\u{00E9}" . ' Sample', '10'], $tables[0]['rows'][0]);
    }

    public function testEveryCellIsShownAsText(): void
    {
        $page = StandingsCsv::page("<b>Fleet</b>\nSkipper,Points\n<script>alert(1)</script>,=1+1\n");

        $this->assertStringNotContainsString('<script>', $page);
        $this->assertStringNotContainsString('<b>', $page);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $page);
        $this->assertStringContainsString('=1+1', $page);
    }

    public function testFilesWithNothingToShowAreNotStandings(): void
    {
        foreach (['', "Just a heading\n", "Skipper,Points\n", "PK\x03\x04\x00\x00", "a,b\n\x01\x02,c\n"] as $bytes) {
            $this->assertNull(StandingsCsv::parse($bytes), bin2hex($bytes));
        }
    }

    public function testServedPageCarriesTheSizingScript(): void
    {
        $page = ServedCopy::build(self::TWO_FLEETS, StandingsCsv::KIND, 'utf-8');

        $this->assertStringContainsString('<table class="summarytable">', $page);
        $this->assertStringContainsString("<script>\n" . ServedCopy::script() . "</script>\n</body>", $page);
    }

    public function testSearchText(): void
    {
        $this->assertStringContainsString('2 Sam Sample 900', StandingsCsv::searchText(self::TWO_FLEETS));
    }

    public function testCsvIsAcceptedForStandingsAndRejectedForARegatta(): void
    {
        $checks = new CheckRunner();
        $result = $checks->run(self::TWO_FLEETS, new CheckOptions(maxBytes: 100000, regattaName: 'Standings', standings: true));

        $this->assertTrue($result->isClean());
        $this->assertSame(StandingsCsv::KIND, $result->parsed->templateKind);
        $this->assertTrue($checks->run(self::TWO_FLEETS, new CheckOptions(maxBytes: 100000))->isRejected());
    }

    public function testAPlainHtmlTableIsAcceptedForStandingsOnly(): void
    {
        $html   = '<html><body><table><tr><th>Skipper</th></tr><tr><td>Pat Example</td></tr></table></body></html>';
        $checks = new CheckRunner();

        $this->assertTrue($checks->run($html, new CheckOptions(maxBytes: 100000, standings: true))->isClean());
        $this->assertTrue($checks->run($html, new CheckOptions(maxBytes: 100000))->isRejected());
    }

    public function testARegattaResultsFileOnAStandingsEntryWarns(): void
    {
        $result = (new CheckRunner())->run(
            (string) file_get_contents(__DIR__ . '/fixtures/results.html'),
            new CheckOptions(maxBytes: 1000000, regattaName: 'Standings', standings: true)
        );

        $this->assertContains('results_as_standings', array_map(static fn (Finding $f) => $f->code, $result->findings));
    }

    public function testBulkListTypeColumnIsOptional(): void
    {
        $without = BulkList::parse("season,name,date,file\n2020,Open,2020-06-01,a.html\n");
        $with    = BulkList::parse("season,name,date,file,type\n2020,Open,2020-06-01,a.html,\n2020,Totals,2020-11-01,b.html,Standings\n2020,Other,2020-11-01,c.html,series\n");

        $this->assertSame('regatta', $without['rows'][0]['kind']);
        $this->assertSame(['regatta', 'standings', 'series'], array_column($with['rows'], 'kind'));
        $this->assertSame('COM_SAILWAVEIMPORT_IMPORT_ERROR_TYPE', $with['rows'][2]['error']);
    }
}
