<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

/**
 * Turns the report of a check started by hand into what the person is told on Post Results.
 * Pure, so it can be tested without Joomla: it returns language keys, and a count where the
 * sentence depends on one (the caller uses Text::plural for those).
 */
final class CheckNowMessage
{
    /**
     * @param array<string,int|string|null> $report From Pickup::runNow().
     *
     * @return array{type:string, parts:list<array{0:string,1?:int}>}
     */
    public static function build(array $report): array
    {
        if ((int) ($report['configured'] ?? 0) !== 1) {
            return ['type' => 'error', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_NOT_SET_UP']]];
        }

        if (($report['problem'] ?? null) !== null) {
            return ['type' => 'error', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_PROBLEM']]];
        }

        if ((int) ($report['busy'] ?? 0) === 1) {
            return ['type' => 'notice', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_BUSY']]];
        }

        $tooSoon = (int) ($report['too_soon'] ?? 0);

        if ($tooSoon > 0) {
            return ['type' => 'notice', 'parts' => [['COM_SAILWAVEIMPORT_CHECK_TOO_SOON', $tooSoon]]];
        }

        $parts = [];
        $type  = 'message';

        foreach (['waiting' => 'COM_SAILWAVEIMPORT_CHECK_N_WAITING', 'auto_posted' => 'COM_SAILWAVEIMPORT_CHECK_N_POSTED', 'rejected' => 'COM_SAILWAVEIMPORT_CHECK_N_REJECTED', 'duplicates' => 'COM_SAILWAVEIMPORT_CHECK_N_DUPLICATES'] as $field => $key) {
            $n = (int) ($report[$field] ?? 0);

            if ($n > 0) {
                $parts[] = [$key, $n];
            }
        }

        $errors = (int) ($report['errors'] ?? 0);

        if ($errors > 0) {
            $parts[] = ['COM_SAILWAVEIMPORT_CHECK_N_ERRORS', $errors];
            $type    = 'warning';
        }

        if ($parts === []) {
            $parts[] = ['COM_SAILWAVEIMPORT_CHECK_NOTHING_NEW'];
        }

        $arriving = (int) ($report['still_arriving'] ?? 0);

        if ($arriving > 0) {
            $parts[] = ['COM_SAILWAVEIMPORT_CHECK_N_ARRIVING', $arriving];

            $ready = (int) ($report['next_ready'] ?? 0);
            $parts[] = $ready > 0 ? ['COM_SAILWAVEIMPORT_CHECK_AGAIN_IN', $ready] : ['COM_SAILWAVEIMPORT_CHECK_AGAIN_SOON'];
        }

        return ['type' => $type, 'parts' => $parts];
    }
}
