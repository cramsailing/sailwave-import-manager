<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\VersionRules;

final class VersionRulesTest extends TestCase
{
    // ------------------------------------------------------------- take down

    public function testOnlyTheLiveVersionCanBeTakenDown(): void
    {
        $this->assertNull(VersionRules::takeDown('current', true));

        foreach (['waiting', 'replaced', 'rejected', 'withdrawn'] as $state) {
            $this->assertSame('COM_SAILWAVEIMPORT_ERROR_NOT_LIVE', VersionRules::takeDown($state, true), $state);
        }
    }

    public function testTakingDownNeedsTheConfirmation(): void
    {
        $this->assertSame('COM_SAILWAVEIMPORT_ERROR_CONFIRM_TAKE_DOWN', VersionRules::takeDown('current', false));
    }

    // -------------------------------------------------------------- put back

    public function testAPosterCanUndoOnlyTheLatestReplacement(): void
    {
        // Unchanged from before: what is live does not matter for a replaced version.
        $this->assertNull(VersionRules::putBack('replaced', true, true, false));
        $this->assertSame('COM_SAILWAVEIMPORT_ERROR_RESTORE_OLDER', VersionRules::putBack('replaced', false, true, false));
        $this->assertNull(VersionRules::putBack('replaced', false, true, true));
    }

    public function testAPosterCanPutBackTheLatestTakeDownWhileThePageIsEmpty(): void
    {
        $this->assertNull(VersionRules::putBack('withdrawn', true, false, false));
    }

    public function testPuttingBackATakeDownOverLiveResultsOrAnOlderOneNeedsManage(): void
    {
        $needs = 'COM_SAILWAVEIMPORT_ERROR_PUT_BACK_NEEDS_MANAGE';

        $this->assertSame($needs, VersionRules::putBack('withdrawn', true, true, false));
        $this->assertSame($needs, VersionRules::putBack('withdrawn', false, false, false));
        $this->assertNull(VersionRules::putBack('withdrawn', true, true, true));
        $this->assertNull(VersionRules::putBack('withdrawn', false, true, true));
    }

    public function testWaitingLiveAndRejectedFilesAreNeverPutBack(): void
    {
        foreach (['waiting', 'current', 'rejected'] as $state) {
            $this->assertSame('COM_SAILWAVEIMPORT_ERROR_NOT_RESTORABLE', VersionRules::putBack($state, true, false, true), $state);
        }
    }

    // ---------------------------------------------------------------- delete

    public function testDeletingNeedsManage(): void
    {
        $this->assertSame('COM_SAILWAVEIMPORT_ERROR_DELETE_NEEDS_MANAGE', VersionRules::delete('replaced', false, true));
    }

    public function testTheLiveVersionIsNeverDeleted(): void
    {
        $this->assertSame('COM_SAILWAVEIMPORT_ERROR_DELETE_LIVE', VersionRules::delete('current', true, true));
    }

    public function testAnyStoredVersionThatIsNotLiveCanBeDeletedOnceConfirmed(): void
    {
        foreach (['waiting', 'replaced', 'rejected', 'withdrawn'] as $state) {
            $this->assertNull(VersionRules::delete($state, true, true), $state);
            $this->assertSame('COM_SAILWAVEIMPORT_ERROR_CONFIRM_DELETE', VersionRules::delete($state, true, false), $state);
        }
    }

    public function testAnUnknownStateIsRefused(): void
    {
        $this->assertSame('COM_SAILWAVEIMPORT_ERROR_NOT_FOUND', VersionRules::delete('something-else', true, true));
    }

    // -------------------------------------------------- re-sends and preview

    public function testAnIdenticalReSendOfATakenDownFileIsADuplicate(): void
    {
        // So the pickup never stores it again and automatic posting never puts it back.
        $this->assertContains('withdrawn', VersionRules::DUPLICATE_STATES);
        $this->assertNotContains('replaced', VersionRules::DUPLICATE_STATES);
    }

    public function testATakenDownFileCanBePreviewedButARejectedOneCannot(): void
    {
        $this->assertContains('withdrawn', VersionRules::PREVIEW_STATES);
        $this->assertNotContains('rejected', VersionRules::PREVIEW_STATES);
    }

    // -------------------------------------------------------------- wording

    public function testEveryReasonHasWording(): void
    {
        $ini  = parse_ini_file(__DIR__ . '/../src/com_sailwaveimport/site/language/en-GB/com_sailwaveimport.ini');
        $code = (string) file_get_contents(__DIR__ . '/../src/com_sailwaveimport/admin/src/Service/VersionRules.php');

        preg_match_all("/'(COM_SAILWAVEIMPORT_[A-Z_]+)'/", $code, $m);
        $this->assertNotEmpty($m[1]);

        foreach (array_unique($m[1]) as $key) {
            $this->assertArrayHasKey($key, $ini, $key);
        }

        $this->assertArrayHasKey('COM_SAILWAVEIMPORT_UPLOAD_STATE_WITHDRAWN', $ini);
    }

    public function testEveryStateAfterWaitingHasAReviewPageTitle(): void
    {
        $ini = parse_ini_file(__DIR__ . '/../src/com_sailwaveimport/site/language/en-GB/com_sailwaveimport.ini');

        foreach ([VersionRules::CURRENT, VersionRules::REPLACED, VersionRules::REJECTED, VersionRules::WITHDRAWN] as $state) {
            $this->assertArrayHasKey('COM_SAILWAVEIMPORT_UI_V_STATE_TITLE_' . strtoupper($state), $ini, $state);
        }
    }
}
