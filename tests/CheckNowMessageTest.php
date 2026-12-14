<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\CheckNowMessage;

final class CheckNowMessageTest extends TestCase
{
    /** @param array<string,int|string|null> $over */
    private static function report(array $over = []): array
    {
        return $over + ['configured' => 1, 'busy' => 0, 'too_soon' => 0, 'taken' => 0, 'waiting' => 0, 'auto_posted' => 0, 'rejected' => 0, 'duplicates' => 0, 'still_arriving' => 0, 'next_ready' => null, 'errors' => 0, 'problem' => null];
    }

    public function testNothingNew(): void
    {
        $this->assertSame(['type' => 'message', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_NOTHING_NEW']]], CheckNowMessage::build(self::report()));
    }

    public function testEachKindOfArrivalIsCounted(): void
    {
        $m = CheckNowMessage::build(self::report(['taken' => 5, 'waiting' => 2, 'auto_posted' => 1, 'rejected' => 1, 'duplicates' => 1]));

        $this->assertSame('message', $m['type']);
        $this->assertSame([
            ['COM_SAILWAVEIMPORT_CHECK_N_WAITING', 2],
            ['COM_SAILWAVEIMPORT_CHECK_N_POSTED', 1],
            ['COM_SAILWAVEIMPORT_CHECK_N_REJECTED', 1],
            ['COM_SAILWAVEIMPORT_CHECK_N_DUPLICATES', 1],
        ], $m['parts']);
    }

    public function testAFileStillArrivingIsExplainedWithWhenToTryAgain(): void
    {
        $m = CheckNowMessage::build(self::report(['still_arriving' => 1, 'next_ready' => 42]));

        $this->assertSame([
            ['COM_SAILWAVEIMPORT_CHECK_NOTHING_NEW'],
            ['COM_SAILWAVEIMPORT_CHECK_N_ARRIVING', 1],
            ['COM_SAILWAVEIMPORT_CHECK_AGAIN_IN', 42],
        ], $m['parts']);
    }

    public function testStillArrivingWithoutATimeSaysAMinute(): void
    {
        $m = CheckNowMessage::build(self::report(['waiting' => 1, 'still_arriving' => 2]));

        $this->assertSame([
            ['COM_SAILWAVEIMPORT_CHECK_N_WAITING', 1],
            ['COM_SAILWAVEIMPORT_CHECK_N_ARRIVING', 2],
            ['COM_SAILWAVEIMPORT_CHECK_AGAIN_SOON'],
        ], $m['parts']);
    }

    public function testUnreadableFilesMakeItAWarning(): void
    {
        $m = CheckNowMessage::build(self::report(['errors' => 1]));

        $this->assertSame('warning', $m['type']);
        $this->assertSame([['COM_SAILWAVEIMPORT_CHECK_N_ERRORS', 1]], $m['parts']);
    }

    public function testBusyAndTooSoonAreNoticesNotErrors(): void
    {
        $this->assertSame(['type' => 'notice', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_BUSY']]], CheckNowMessage::build(self::report(['busy' => 1])));
        $this->assertSame(['type' => 'notice', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_TOO_SOON', 17]]], CheckNowMessage::build(self::report(['too_soon' => 17])));
    }

    public function testSetupTroubleNamesNoPath(): void
    {
        $this->assertSame(['type' => 'error', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_NOT_SET_UP']]], CheckNowMessage::build(self::report(['configured' => 0])));
        $this->assertSame(['type' => 'error', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_PROBLEM']]], CheckNowMessage::build(self::report(['problem' => 'the inbox folder does not exist'])));
    }

    public function testEveryKeyItUsesIsInTheSiteLanguageFile(): void
    {
        $ini  = (string) file_get_contents(__DIR__ . '/../src/com_sailwaveimport/site/language/en-GB/com_sailwaveimport.ini');
        $keys = ['COM_SAILWAVEIMPORT_CHECK_NOW', 'COM_SAILWAVEIMPORT_CHECK_NOW_HINT', 'COM_SAILWAVEIMPORT_CHECK_NOT_SET_UP', 'COM_SAILWAVEIMPORT_CHECK_PROBLEM', 'COM_SAILWAVEIMPORT_CHECK_BUSY', 'COM_SAILWAVEIMPORT_CHECK_NOTHING_NEW', 'COM_SAILWAVEIMPORT_CHECK_AGAIN_SOON'];

        foreach (['TOO_SOON', 'N_WAITING', 'N_POSTED', 'N_REJECTED', 'N_DUPLICATES', 'N_ERRORS', 'N_ARRIVING', 'AGAIN_IN'] as $plural) {
            $keys[] = 'COM_SAILWAVEIMPORT_CHECK_' . $plural;
            $keys[] = 'COM_SAILWAVEIMPORT_CHECK_' . $plural . '_1';
        }

        foreach ($keys as $key) {
            $this->assertMatchesRegularExpression('/^' . $key . '="[^"]+"$/m', $ini, $key);
        }
    }
}
