<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\RegattaMatcher;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SailwaveParser;

final class RegattaMatcherTest extends TestCase
{
    use FixtureTrait;

    private function find(string $file, array $regattas): ?int
    {
        return (new RegattaMatcher())->find((new SailwaveParser())->parse(self::fixture($file)), $regattas);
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
