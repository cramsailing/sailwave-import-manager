<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\RegattaMatcher;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SailwaveParser;

final class RegattaMatcherTest extends TestCase
{
    use FixtureTrait;

    private function find(string $file, array $regattas, int $currentSeason = 2027): ?int
    {
        // The fixtures are for 2027; a regatta is in that season unless a test says otherwise.
        $regattas = array_map(static fn (array $r): array => $r + ['season' => 2027], $regattas);

        return (new RegattaMatcher())->find((new SailwaveParser())->parse(self::fixture($file)), $regattas, $currentSeason);
    }

    public function testYearInTheFileMatchesOnlyThatSeason(): void
    {
        $regattas = [['id' => 1, 'match_text' => 'Example Regatta', 'season' => 2027], ['id' => 2, 'match_text' => 'Example Regatta', 'season' => 2028]];

        // Also when the file's season is now an earlier one.
        $this->assertSame(1, $this->find('results-v2.html', $regattas, 2028));
    }

    public function testYearWithNoRegattaInThatSeasonGivesNull(): void
    {
        $this->assertNull($this->find('results-v2.html', [['id' => 1, 'match_text' => 'Example Regatta', 'season' => 2028]], 2028));
    }

    public function testWithoutAYearOnlyCurrentAndLaterSeasonsMatch(): void
    {
        $file = (new SailwaveParser())->parse(str_replace(' 2027', '', self::fixture('results-v2.html')));
        $old  = ['id' => 1, 'match_text' => 'Example Regatta', 'season' => 2026];
        $now  = ['id' => 2, 'match_text' => 'Example Regatta', 'season' => 2027];

        $this->assertNull($file->year());
        $this->assertSame(2, (new RegattaMatcher())->find($file, [$old, $now], 2027));
        $this->assertNull((new RegattaMatcher())->find($file, [$old], 2027));
    }

    public function testSingleMatchOnEventOrVenue(): void
    {
        $regattas = [['id' => 1, 'match_text' => 'Another Cup'], ['id' => 2, 'match_text' => 'marina café']];

        $this->assertSame(2, $this->find('results-v2.html', $regattas));
        $this->assertSame(1, $this->find('results-v2-other-event.html', $regattas));
    }

    public function testNoMatchGivesNull(): void
    {
        $this->assertNull($this->find('results-v2.html', [['id' => 1, 'match_text' => 'Somewhere Else']]));
    }

    public function testAmbiguousMatchGivesNull(): void
    {
        $regattas = [['id' => 1, 'match_text' => 'Example Regatta'], ['id' => 2, 'match_text' => 'Marina']];

        $this->assertNull($this->find('results-v2.html', $regattas));
    }

    public function testEmptyMatchTextNeverMatches(): void
    {
        $this->assertNull($this->find('results-v2.html', [['id' => 1, 'match_text' => '  ']]));
    }

    public function testBlogFilesNeverMatch(): void
    {
        $this->assertNull($this->find('blog.html', [['id' => 1, 'match_text' => 'Example Regatta']]));
    }
}
