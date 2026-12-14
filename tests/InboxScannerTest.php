<?php

declare(strict_types=1);

namespace SailwaveImportManager\Tests;

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\InboxScanner;

final class InboxScannerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/sw-inbox-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/acct1', 0777, true);
        mkdir($this->root . '/acct2', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    private function file(string $rel, int $age, string $body = 'x'): string
    {
        $p = $this->root . '/' . $rel;
        file_put_contents($p, $body);
        touch($p, time() - $age);

        return $p;
    }

    public function testTakesSettledFilesFromEachAccountFolder(): void
    {
        $this->file('acct1/a.html', 300);
        $this->file('acct2/b.html', 200);
        $r = (new InboxScanner())->scan($this->root, 60, time());

        $this->assertSame(['acct1/a.html', 'acct2/b.html'], array_map(fn ($f) => $f->account . '/' . $f->name, $r['files']));
    }

    public function testFileChangedRecentlyIsLeftAlone(): void
    {
        $this->file('acct1/new.html', 5);
        $r = (new InboxScanner())->scan($this->root, 60, time());

        $this->assertSame([], $r['files']);
        $this->assertSame(InboxScanner::UNSTABLE, $r['skipped'][0]['reason']);
    }

    public function testAFileStillArrivingCarriesItsModifiedTime(): void
    {
        $now = time();
        $this->file('acct1/new.html', 5);
        $r = (new InboxScanner())->scan($this->root, 60, $now);

        $this->assertEqualsWithDelta($now - 5, $r['skipped'][0]['mtime'], 1);
    }

    public function testLinksDotFilesLooseFilesAndFoldersAreIgnored(): void
    {
        $outside = $this->file('secret.txt', 500);
        symlink($outside, $this->root . '/acct1/link.html');
        $this->file('acct1/.hidden', 500);
        $this->file('loose.html', 500);
        mkdir($this->root . '/acct1/sub');
        mkdir($this->root . '/.taken/acct1', 0777, true);
        $this->file('.taken/acct1/old.html', 500);
        $r = (new InboxScanner())->scan($this->root, 60, time());

        $this->assertSame([], $r['files']);
        $reasons = array_column($r['skipped'], 'reason');
        $this->assertContains(InboxScanner::LINK, $reasons);
        $this->assertContains(InboxScanner::NOT_FILE, $reasons);
    }

    public function testMissingInboxIsReported(): void
    {
        $this->assertSame('missing', (new InboxScanner())->scan($this->root . '/nope', 60, time())['problem']);
        $this->assertSame('missing', (new InboxScanner())->scan('', 60, time())['problem']);
    }

    public function testOldestFirstAndCapped(): void
    {
        $this->file('acct1/new.html', 100);
        $this->file('acct1/old.html', 900);
        $this->file('acct1/mid.html', 500);
        $r = (new InboxScanner())->scan($this->root, 60, time(), 2);

        $this->assertSame(['old.html', 'mid.html'], array_map(fn ($f) => $f->name, $r['files']));
    }
}
