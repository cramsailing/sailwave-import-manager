<?php

declare(strict_types=1);

namespace SailwaveImportManager\Tests;

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\NotificationBuilder;

final class NotificationBuilderTest extends TestCase
{
    private function builder(): NotificationBuilder
    {
        // Echo the key and its values so the test sees what would be filled in.
        return new NotificationBuilder(static fn (string $k, string ...$p): string => $k . ($p ? '[' . implode('|', $p) . ']' : ''));
    }

    public function testArrivalNamesRegattaSenderAndLink(): void
    {
        $m = $this->builder()->arrived([
            'regattaName' => 'Spring Cup', 'source' => 'scorer', 'sourceType' => 'ftp', 'originalName' => 'results.html',
            'event' => 'Spring Cup 2027', 'statusLine' => 'FINAL', 'raceCount' => 3, 'notes' => ['Check the venue'],
            'reviewUrl' => 'https://example.org/r?id=4',
        ]);

        $this->assertStringContainsString('Spring Cup', $m['subject']);
        $this->assertStringContainsString('MAIL_FROM_FTP[scorer]', $m['body']);
        $this->assertStringContainsString('- Check the venue', $m['body']);
        $this->assertStringContainsString('https://example.org/r?id=4', $m['body']);
    }

    public function testUnassignedArrivalSaysSo(): void
    {
        $m = $this->builder()->arrived(['regattaName' => null, 'source' => '7', 'sourceType' => 'form', 'originalName' => 'a.html', 'reviewUrl' => 'u']);

        $this->assertStringContainsString('MAIL_UNASSIGNED', $m['subject']);
        $this->assertStringContainsString('MAIL_FROM_FORM[7]', $m['body']);
    }

    public function testRejectionListsEachReason(): void
    {
        $m = $this->builder()->rejected(['source' => 'scorer', 'sourceType' => 'ftp', 'originalName' => 'x.bin', 'reasons' => ['Not HTML', 'Too big']]);

        $this->assertStringContainsString("- Not HTML\n- Too big", $m['body']);
    }

    public function testPostedOffersTheUndoLinkAndTellsPublishFromRestore(): void
    {
        $f = ['regattaName' => 'Spring Cup', 'byName' => 'A Person', 'statusLine' => 'FINAL', 'raceCount' => 3, 'regattaUrl' => 'https://example.org/p', 'undoUrl' => 'https://example.org/u'];
        $pub = $this->builder()->posted($f + ['action' => 'published']);
        $res = $this->builder()->posted($f + ['action' => 'restored']);

        $this->assertStringContainsString('https://example.org/u', $pub['body']);
        $this->assertStringContainsString('PUBLISHED', $pub['subject']);
        $this->assertStringContainsString('RESTORED', $res['subject']);
    }

    public function testTakenDownNamesRegattaAndWhoAndSaysHowToPutItBack(): void
    {
        $m = $this->builder()->takenDown(['regattaName' => 'Spring Cup', 'byName' => 'A Person', 'regattaUrl' => 'https://example.org/p', 'postUrl' => 'https://example.org/post']);

        $this->assertStringContainsString('MAIL_TAKEN_DOWN_SUBJECT[Spring Cup]', $m['subject']);
        $this->assertStringContainsString('MAIL_TAKEN_DOWN_INTRO[Spring Cup|A Person]', $m['body']);
        $this->assertStringContainsString("MAIL_PUT_BACK\nhttps://example.org/post", $m['body']);
    }

    public function testDeletedNamesTheFileButNotItsContents(): void
    {
        $m = $this->builder()->deleted(['regattaName' => 'Spring Cup', 'originalName' => 'results.html', 'stateLabel' => 'replaced', 'byName' => 'A Manager']);

        $this->assertStringContainsString('MAIL_DELETED_SUBJECT[Spring Cup]', $m['subject']);
        $this->assertStringContainsString('MAIL_DELETED_INTRO[Spring Cup|A Manager]', $m['body']);
        $this->assertStringContainsString('MAIL_FILE[results.html]', $m['body']);
        $this->assertStringContainsString('MAIL_WAS[replaced]', $m['body']);
    }

    public function testDeletingAnUnassignedFileSaysSo(): void
    {
        $m = $this->builder()->deleted(['regattaName' => null, 'originalName' => 'test.html', 'stateLabel' => 'waiting', 'byName' => 'A Manager']);

        $this->assertStringContainsString('MAIL_UNASSIGNED', $m['subject']);
    }
}
