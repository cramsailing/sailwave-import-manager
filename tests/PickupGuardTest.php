<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\PickupGuard;

final class PickupGuardTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/sw-guard-' . bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testASecondRunIsRefusedWhileTheFirstHoldsTheLock(): void
    {
        $first  = new PickupGuard($this->root);
        $second = new PickupGuard($this->root);

        $this->assertTrue($first->acquire());
        $this->assertFalse($second->acquire());

        $first->release();
        $this->assertTrue($second->acquire());
        $second->release();
    }

    public function testTheLockIsADotFileTheScannerSkips(): void
    {
        $guard = new PickupGuard($this->root);
        $guard->acquire();

        $this->assertFileExists($this->root . '/' . PickupGuard::LOCK);
        $this->assertStringStartsWith('.', PickupGuard::LOCK);
        $this->assertStringStartsWith('.', PickupGuard::MARK);
        $guard->release();
    }

    public function testAcquiringTwiceInOneRunIsHarmless(): void
    {
        $guard = new PickupGuard($this->root);

        $this->assertTrue($guard->acquire());
        $this->assertTrue($guard->acquire());
        $guard->release();
        $guard->release();
        $this->assertTrue((new PickupGuard($this->root))->acquire());
    }

    public function testAFolderThatCannotHoldTheLockStillLetsTheRunGoAhead(): void
    {
        $this->assertTrue((new PickupGuard($this->root . '/missing'))->acquire());
    }

    public function testFirstCheckByHandIsAllowed(): void
    {
        $this->assertSame(0, (new PickupGuard($this->root))->secondsUntilManual(30, time()));
    }

    public function testChecksByHandAreSpacedOut(): void
    {
        $guard = new PickupGuard($this->root);
        $now   = time();
        $guard->markManual($now - 10);

        $this->assertSame(20, $guard->secondsUntilManual(30, $now));
        $this->assertSame(0, $guard->secondsUntilManual(30, $now + 20));
        // The spacing is for the whole site: another person's guard sees the same mark.
        $this->assertSame(20, (new PickupGuard($this->root))->secondsUntilManual(30, $now));
    }

    public function testAMarkFromTheFutureCountsAsJustNow(): void
    {
        $guard = new PickupGuard($this->root);
        $now   = time();
        $guard->markManual($now + 500);

        $this->assertSame(30, $guard->secondsUntilManual(30, $now));
    }

    public function testTheGapOptionIsKeptWithinBounds(): void
    {
        $this->assertSame(30, PickupGuard::manualGap('30'));
        $this->assertSame(10, PickupGuard::manualGap(0));
        $this->assertSame(10, PickupGuard::manualGap('nonsense'));
        $this->assertSame(3600, PickupGuard::manualGap(99999));
    }
}
