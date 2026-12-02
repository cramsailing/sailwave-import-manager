<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\ParsedFile;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SailwaveParser;

final class SailwaveParserTest extends TestCase
{
    use FixtureTrait;

    #[DataProvider('templates')]
    public function testRecognisesTheThreeTemplates(string $file, string $kind): void
    {
        $p = (new SailwaveParser())->parse(self::fixture($file));

        $this->assertTrue($p->isSailwave);
        $this->assertSame($kind, $p->templateKind);
        $this->assertSame(2, $p->summaryTableCount);
        $this->assertSame(6, $p->raceTableCount);
        $this->assertSame(3, $p->raceCount);
        $this->assertSame(ParsedFile::STATUS_FINAL, $p->statusKind);
        $this->assertStringContainsString('final as of', $p->statusText);
    }

    public static function templates(): array
    {
        return [
            'Results V2' => ['results-v2.html', ParsedFile::KIND_V2],
            'Results' => ['results.html', ParsedFile::KIND_RESULTS],
            'blog fragment' => ['blog.html', ParsedFile::KIND_BLOG],
        ];
    }

    public function testFullPagesCarryEventAndVenueInTheRightCharset(): void
    {
        foreach (['results-v2.html', 'results.html'] as $file) {
            $p = (new SailwaveParser())->parse(self::fixture($file));

            $this->assertSame('Example Regatta 2027', $p->event);
            $this->assertSame('Marina Café Park', $p->venue, 'ISO-8859-1 byte must decode to é');
            $this->assertSame('ISO-8859-1', $p->charset);
            $this->assertTrue($p->hasEventName());
        }
    }

    public function testBlogFragmentHasNoEventName(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('blog.html'));

        $this->assertSame('', $p->event);
        $this->assertSame('', $p->venue);
        $this->assertFalse($p->hasEventName());
        $this->assertSame('', $p->charset);
    }

    public function testFleetsAndRaceCounts(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('results-v2.html'));

        $this->assertSame(['Alpha Fleet', 'Bravo Fleet'], array_column($p->fleets, 'name'));
        $this->assertSame(['summaryalpha', 'summarybravo'], array_column($p->fleets, 'id'));
        $this->assertSame([3, 3], array_column($p->fleets, 'sailed'));
        $this->assertSame([4, 4], array_column($p->fleets, 'entries'));
    }

    public function testProvisionalStatusAndFewerRaces(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('results-provisional.html'));

        $this->assertSame(ParsedFile::STATUS_PROVISIONAL, $p->statusKind);
        $this->assertSame(2, $p->raceCount);
    }

    public function testScriptsAreSummarised(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('results-v2.html'));

        $this->assertSame(['ajax.googleapis.com'], $p->scriptHosts);
        $this->assertSame(1, $p->inlineScripts);
        $this->assertSame([], $p->unusualContent);

        $blog = (new SailwaveParser())->parse(self::fixture('blog.html'));
        $this->assertSame([], $blog->scriptHosts);
    }

    public function testBrowserSavedPageIsRecognised(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('saved-page.html'));

        $this->assertTrue($p->savedFromBrowser);
        $this->assertTrue($p->isSailwave);
        $this->assertFalse((new SailwaveParser())->parse(self::fixture('results-v2.html'))->savedFromBrowser);
    }

    public function testUnusualContentIsFound(): void
    {
        $p = (new SailwaveParser())->parse(self::fixture('evil-extras.html'));

        $this->assertEqualsCanonicalizing(['form', 'iframe', 'meta refresh'], $p->unusualContent);
        $this->assertContains('scripts.example.net', $p->scriptHosts);
    }

    public function testNonSailwaveAndBinaryAreNotSailwave(): void
    {
        $this->assertFalse((new SailwaveParser())->parse(self::fixture('not-sailwave.html'))->isSailwave);
        $this->assertFalse((new SailwaveParser())->parse(self::fixture('binary.bin'))->isSailwave);
        $this->assertFalse((new SailwaveParser())->parse('')->isSailwave);
    }

    public function testUnknownCharsetFallsBackWithoutError(): void
    {
        $html = str_replace('ISO-8859-1', 'x-no-such-charset', self::fixture('results-v2.html'));

        $this->assertSame('Marina Café Park', (new SailwaveParser())->parse($html)->venue);
    }

    public function testNormaliseIgnoresCaseAndWhitespace(): void
    {
        $this->assertSame('marina café', ParsedFile::normalise("  Marina\u{00A0} CAFÉ \n"));
    }
}
