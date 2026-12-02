<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\VersionPruner;

final class VersionPrunerTest extends TestCase
{
    public function testKeepsTheNewestReplacedVersionsUpToTheLimit(): void
    {
        // Keep 3 in total: the live one plus the 2 newest replaced ones.
        $this->assertSame([7, 6], VersionPruner::idsToDelete([10, 9, 7, 6], 3));
    }

    public function testNothingToDeleteWhenUnderTheLimit(): void
    {
        $this->assertSame([], VersionPruner::idsToDelete([10, 9], 5));
        $this->assertSame([], VersionPruner::idsToDelete([], 1));
    }

    public function testKeepingOneMeansOnlyTheLiveVersion(): void
    {
        $this->assertSame([4, 3], VersionPruner::idsToDelete([4, 3], 1));
    }

    public function testNonsenseLimitsNeverKeepNegativeCounts(): void
    {
        $this->assertSame([4], VersionPruner::idsToDelete([4], 0));
    }
}
