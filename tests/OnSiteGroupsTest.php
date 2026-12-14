<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\OnSiteGroups;

final class OnSiteGroupsTest extends TestCase
{
    private const TODAY = '2027-07-15';

    private static int $id = 0;

    private static function now(): int
    {
        return (int) strtotime(self::TODAY . ' 12:00:00 UTC');
    }

    /** A regatta row as UploadService::regattas() returns it. */
    private static function row(string $date, array $over = []): object
    {
        return (object) ($over + [
            'id'              => ++self::$id,
            'regatta_date'    => $date,
            'current_id'      => null,
            'current_summary' => null,
            'current_decided' => null,
            'previous_id'     => null,
            'withdrawn_id'    => null,
        ]);
    }

    private static function posted(string $date, string $decided, string $kind = 'final', array $over = []): object
    {
        return self::row($date, $over + ['current_id' => 100 + self::$id, 'current_summary' => json_encode(['statusKind' => $kind]), 'current_decided' => $decided]);
    }

    /** @return array<string,list<int>> */
    private static function ids(array $rows): array
    {
        $g = OnSiteGroups::group($rows, self::TODAY, self::now(), 21, 7);

        return array_map(static fn (array $list): array => array_map(static fn (object $r): int => (int) $r->id, $list), $g);
    }

    public function testASettledFinalFromLongAgoIsFoldedAway(): void
    {
        $old = self::posted('2027-05-20', '2027-05-21 10:00:00');

        $this->assertSame([$old->id], self::ids([$old])['earlier']);
    }

    public function testRecentRegattasComeNewestFirst(): void
    {
        $a = self::posted('2027-07-01', '2027-07-02 10:00:00');
        $b = self::posted('2027-07-12', '2027-07-13 10:00:00');
        $c = self::row('2027-07-10');

        $this->assertSame([$b->id, $c->id, $a->id], self::ids([$a, $b, $c])['recent']);
    }

    public function testAnOldRegattaPostedLatelyCountsAsRecent(): void
    {
        $late = self::posted('2027-05-01', '2027-07-10 09:00:00');

        $this->assertSame([$late->id], self::ids([$late])['recent']);
    }

    public function testTakenDownNeedsALook(): void
    {
        $down = self::row('2027-05-01', ['withdrawn_id' => 7]);

        $this->assertSame([$down->id], self::ids([$down])['attention']);
    }

    public function testProvisionalStaysUntilFinalIsPosted(): void
    {
        $prov = self::posted('2027-04-10', '2027-04-11 09:00:00', 'provisional');

        $this->assertSame([$prov->id], self::ids([$prov])['attention']);
    }

    public function testAReplacementStaysInViewForTheSettlePeriodOnly(): void
    {
        $fresh = self::posted('2027-06-01', '2027-07-12 09:00:00', 'final', ['previous_id' => 3]);
        $old   = self::posted('2027-06-02', '2027-07-01 09:00:00', 'final', ['previous_id' => 4]);
        $ids   = self::ids([$fresh, $old]);

        $this->assertSame([$fresh->id], $ids['attention']);
        $this->assertSame([$old->id], $ids['recent']);
    }

    public function testAFirstFinalPostIsNotFlagged(): void
    {
        $first = self::posted('2027-07-13', '2027-07-14 09:00:00');

        $this->assertSame([], self::ids([$first])['attention']);
    }

    public function testOnlyTheNextTwoAreShownAndTheRestFolded(): void
    {
        $d = self::row('2027-09-01');
        $b = self::row('2027-07-20');
        $c = self::row('2027-08-02');
        $e = self::row('2028-05-30');
        $ids = self::ids([$d, $b, $c, $e]);

        $this->assertSame([$b->id, $c->id], $ids['next']);
        $this->assertSame([$d->id, $e->id], $ids['later']);
    }

    public function testEveryRegattaLandsInExactlyOneGroup(): void
    {
        $rows = [
            self::posted('2027-05-20', '2027-05-21 10:00:00'),
            self::row('2027-05-01', ['withdrawn_id' => 7]),
            self::row('2027-08-02'),
            self::row('2027-06-01'),
            self::posted('2027-07-12', '2027-07-13 10:00:00', 'provisional'),
        ];
        $all = array_merge(...array_values(self::ids($rows)));
        sort($all);

        $this->assertSame(array_map(static fn (object $r): int => (int) $r->id, $rows), $all);
    }

    public function testOptionsAreKeptInRange(): void
    {
        $this->assertSame(1, OnSiteGroups::recentDays(0));
        $this->assertSame(120, OnSiteGroups::recentDays('999'));
        $this->assertSame(0, OnSiteGroups::settleDays(-3));
        $this->assertSame(60, OnSiteGroups::settleDays(90));
    }
}
