<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\SeasonPolicy;

final class SeasonPolicyTest extends TestCase
{
    public function testConfiguredSeasonWins(): void
    {
        $this->assertSame(2026, SeasonPolicy::currentSeason(2026, [2025, 2027], 2030));
    }

    public function testZeroMeansNewestSeasonWithAPublishedRegatta(): void
    {
        $this->assertSame(2027, SeasonPolicy::currentSeason(0, [2025, 2027, 2026], 2030));
    }

    public function testFallsBackToThisYearWhenThereAreNoRegattas(): void
    {
        $this->assertSame(2030, SeasonPolicy::currentSeason(0, [], 2030));
    }

    public function testCurrentAndFutureSeasonsArePublic(): void
    {
        $this->assertTrue(SeasonPolicy::canView(2027, 2027, 2, []));
        $this->assertTrue(SeasonPolicy::canView(2028, 2027, 2, []));
    }

    public function testEarlierSeasonsNeedTheConfiguredLevel(): void
    {
        $this->assertFalse(SeasonPolicy::canView(2026, 2027, 2, [1]), 'a guest holds only Public');
        $this->assertTrue(SeasonPolicy::canView(2026, 2027, 2, [1, 2]), 'a registered user holds level 2');
        $this->assertFalse(SeasonPolicy::canView(2026, 2027, 7, [1, 2]), 'a stricter level is respected');
        $this->assertTrue(SeasonPolicy::canView(2026, 2027, 1, [1]), 'level 1 makes earlier seasons public too');
    }

    public function testRolloverNeedsNoManualStep(): void
    {
        // The same 2027 page is public while 2027 is current and members-only once 2028 starts.
        $this->assertTrue(SeasonPolicy::canView(2027, SeasonPolicy::currentSeason(0, [2027], 2027), 2, [1]));
        $this->assertFalse(SeasonPolicy::canView(2027, SeasonPolicy::currentSeason(0, [2027, 2028], 2028), 2, [1]));
    }
}
