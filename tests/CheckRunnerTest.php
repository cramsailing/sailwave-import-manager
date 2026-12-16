<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckOptions;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckRunner;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;

final class CheckRunnerTest extends TestCase
{
    use FixtureTrait;

    private function check(string $file, ?CheckOptions $o = null): \SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckResult
    {
        return (new CheckRunner())->run(self::fixture($file), $o ?? new CheckOptions(maxBytes: 2 * 1024 * 1024));
    }

    private function matching(array $extra = []): CheckOptions
    {
        return new CheckOptions(
            maxBytes: 2 * 1024 * 1024,
            regattaName: 'Example Regatta',
            matchText: $extra['matchText'] ?? 'Example Regatta',
            currentRaceCount: $extra['races'] ?? null,
            currentStatusKind: $extra['status'] ?? null,
            currentStatusText: $extra['asOf'] ?? null,
            regattaSeason: $extra['season'] ?? 2027,
        );
    }

    public function testAcceptsEachTemplateCleanlyWhenRegattaMatches(): void
    {
        foreach (['results-v2.html', 'results.html'] as $file) {
            $r = $this->check($file, $this->matching());
            $this->assertFalse($r->isRejected(), $file);
            $this->assertTrue($r->isClean(), $file . ' ' . implode(',', $r->codes()));
        }
    }

    public function testBlogFileIsAcceptedButWarned(): void
    {
        $r = $this->check('blog.html', $this->matching());

        $this->assertFalse($r->isRejected());
        $this->assertFalse($r->isClean());
        $this->assertContains('blog_no_event', $r->codes());
    }

    public function testRejectsNonSailwaveEmptyBinaryAndOversize(): void
    {
        $this->assertContains('not_sailwave', $this->check('not-sailwave.html')->codes());
        $this->assertContains('not_html', $this->check('binary.bin')->codes());
        $this->assertSame(['empty'], (new CheckRunner())->run('', new CheckOptions(1000))->codes());

        $big = $this->check('results-v2.html', new CheckOptions(maxBytes: 1000));
        $this->assertSame(['too_large'], $big->codes());
        $this->assertSame([(string) (int) ceil(strlen(self::fixture('results-v2.html')) / 1024), '1'], $big->findings[0]->params);

        foreach (['not-sailwave.html', 'binary.bin'] as $file) {
            $this->assertTrue($this->check($file)->isRejected());
        }
    }

    public function testEventMismatchWarnsWithBothNames(): void
    {
        $r = $this->check('results-v2-other-event.html', $this->matching());
        $f = $r->of(Finding::WARN)[0];

        $this->assertSame('event_mismatch', $f->code);
        $this->assertSame(['Another Cup 2027', 'Example Regatta'], $f->params);
        $this->assertFalse($r->isClean());
        $this->assertFalse($r->isRejected(), 'a mismatch can be overridden, so it must not reject');
    }

    public function testFileForAnotherYearIsWarnedAndNeverClean(): void
    {
        $r = $this->check('results-v2.html', $this->matching(['season' => 2028]));
        $f = $r->of(Finding::WARN)[0];

        $this->assertSame('year_mismatch', $f->code);
        $this->assertSame(['2027', 'Example Regatta', '2028'], $f->params);
        $this->assertFalse($r->isClean());
        $this->assertFalse($r->isRejected());
    }

    public function testMatchIgnoresCaseAndAlsoLooksAtTheVenue(): void
    {
        $this->assertTrue($this->check('results-v2.html', $this->matching(['matchText' => 'MARINA CAFÉ']))->isClean());
    }

    public function testNoMatchTextIsOnlyANote(): void
    {
        $r = $this->check('results-v2.html', $this->matching(['matchText' => '']));

        $this->assertContains('no_match_text', $r->codes());
        $this->assertTrue($r->isClean());
    }

    public function testProvisionalIsShownProminentlyButDoesNotBlock(): void
    {
        $r = $this->check('results-provisional.html', $this->matching());

        $this->assertSame('provisional', $r->of(Finding::INFO)[0]->code);
        $this->assertTrue($r->isClean());
    }

    public function testFewerRacesHoldsTheFile(): void
    {
        $r = $this->check('results-provisional.html', $this->matching(['races' => 3]));

        $this->assertTrue($r->isHeld());
        $this->assertSame(['2', '3'], $r->of(Finding::HOLD)[0]->params);
        $this->assertFalse($r->isClean());
        $this->assertFalse($r->isRejected());
    }

    public function testFinalBecomingProvisionalHoldsTheFile(): void
    {
        $r = $this->check('results-provisional.html', $this->matching(['status' => 'final']));

        $this->assertContains('final_to_provisional', $r->codes());
        $this->assertTrue($r->isHeld());
    }

    public function testSameOrMoreRacesAndFinalOverFinalAreNotHeld(): void
    {
        $this->assertFalse($this->check('results-v2.html', $this->matching(['races' => 3, 'status' => 'final']))->isHeld());
        $this->assertFalse($this->check('results-v2.html', $this->matching(['races' => 1, 'status' => 'provisional']))->isHeld());
    }

    public function testFileOlderThanTheLiveOneIsWarnedAndNotCleanForAutoPosting(): void
    {
        // results-v2.html says "as of 9:30 on June 12, 2027".
        $r = $this->check('results-v2.html', $this->matching(['asOf' => 'Results are final as of 10:15 on June 12, 2027']));

        $this->assertContains('older_than_live', $r->codes());
        $this->assertTrue($r->has(Finding::WARN));
        $this->assertFalse($r->isClean());
        $this->assertSame(['9:30 on June 12, 2027', '10:15 on June 12, 2027'], $r->of(Finding::WARN)[0]->params);
    }

    public function testSameOrNewerFileOrAnUnreadableTimeIsNotWarnedAsOlder(): void
    {
        $this->assertNotContains('older_than_live', $this->check('results-v2.html', $this->matching(['asOf' => 'Results are final as of 9:30 on June 12, 2027']))->codes());
        $this->assertNotContains('older_than_live', $this->check('results-v2.html', $this->matching(['asOf' => 'Results are provisional as of 8:00 on June 11, 2027']))->codes());
        $this->assertNotContains('older_than_live', $this->check('results-v2.html', $this->matching(['asOf' => 'Results are final']))->codes());
    }

    public function testBrowserSavedPageIsWarned(): void
    {
        $this->assertContains('saved_page', $this->check('saved-page.html', $this->matching())->codes());
    }

    public function testUnusualContentAndScriptHostsAreWarnedSoAutoPostingStops(): void
    {
        $r = $this->check('evil-extras.html', $this->matching());

        $this->assertContains('unusual_content', $r->codes());
        $this->assertContains('unusual_script', $r->codes());
        $this->assertFalse($r->isClean());
    }

    public function testNoRegattaChosenSkipsTheComparison(): void
    {
        $r = $this->check('results-v2-other-event.html');

        $this->assertNotContains('event_mismatch', $r->codes());
    }

    public function testFindingsAreSerialisable(): void
    {
        $r = $this->check('results-v2-other-event.html', $this->matching());

        $this->assertIsString(json_encode(array_map(static fn (Finding $f) => $f->toArray(), $r->findings)));
        $this->assertIsString(json_encode($r->parsed?->toArray()));
    }
}
