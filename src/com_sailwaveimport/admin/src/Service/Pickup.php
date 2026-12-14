<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * One run of the inbox pickup: take each new file once, put it through the same intake as the upload
 * form, tell the people who should know, then move the file out of the inbox.
 */
final class Pickup
{
    public function __construct(
        private readonly UploadService $uploads,
        private readonly Notifier $notifier,
        private readonly Registry $params,
        private readonly InboxScanner $scanner = new InboxScanner(),
    ) {
    }

    /** @return array<string,int|string|null> Counts for the task log. */
    public function run(?int $now = null): array
    {
        return $this->execute($now ?? time(), null);
    }

    /**
     * A check started by a person from Post Results. The same run as the scheduled one, but refused while
     * another run is going and spaced out by the "Wait between checks by hand" option, for the whole site.
     *
     * @return array<string,int|string|null> As run(), plus too_soon (seconds to wait) and next_ready.
     */
    public function runNow(?int $now = null): array
    {
        return $this->execute($now ?? time(), PickupGuard::manualGap($this->params->get('manual_check_seconds', 30)));
    }

    /** @return array<string,int|string|null> */
    private function execute(int $now, ?int $manualGap): array
    {
        $report = ['configured' => 1, 'busy' => 0, 'too_soon' => 0, 'taken' => 0, 'waiting' => 0, 'auto_posted' => 0, 'rejected' => 0, 'duplicates' => 0, 'still_arriving' => 0, 'next_ready' => null, 'errors' => 0, 'purged_rows' => 0, 'purged_files' => 0, 'problem' => null];
        $inbox  = trim((string) $this->params->get('inbox_path', ''));

        if ($inbox === '') {
            $report['configured'] = 0;

            return $report;
        }

        if (InboxPath::problem($inbox, JPATH_ROOT) !== null) {
            $report['problem'] = 'the inbox folder setting is not acceptable';

            return $report;
        }

        if (!is_dir($inbox)) {
            $report['problem'] = 'the inbox folder does not exist';

            return $report;
        }

        // One run at a time, whether the scheduler or a person started it.
        $guard = new PickupGuard($inbox);

        if (!$guard->acquire()) {
            $report['busy'] = 1;

            return $report;
        }

        try {
            if ($manualGap !== null) {
                $report['too_soon'] = $guard->secondsUntilManual($manualGap, $now);

                if ($report['too_soon'] > 0) {
                    return $report;
                }

                $guard->markManual($now);
            }

            return $this->take($inbox, $now, $manualGap, $report);
        } finally {
            $guard->release();
        }
    }

    /**
     * @param array<string,int|string|null> $report
     *
     * @return array<string,int|string|null>
     */
    private function take(string $inbox, int $now, ?int $manualGap, array $report): array
    {
        $wait = max(10, (int) $this->params->get('stability_seconds', 60));
        $scan = $this->scanner->scan($inbox, $wait, $now);

        if ($scan['problem'] !== null) {
            $report['problem'] = 'the inbox folder does not exist';

            return $report;
        }

        foreach ($scan['skipped'] as $skip) {
            if ($skip['reason'] === InboxScanner::UNSTABLE) {
                $report['still_arriving']++;
                // When the soonest of these settles. A check by hand cannot run again before its own gap.
                $ready = max(1, $wait - max(0, $now - (int) ($skip['mtime'] ?? $now)), $manualGap ?? 0);
                $report['next_ready'] = $report['next_ready'] === null ? $ready : min((int) $report['next_ready'], $ready);
            }
        }

        $max = max(10, (int) $this->params->get('max_file_kb', 2048)) * 1024;

        foreach ($scan['files'] as $file) {
            try {
                // Read as data, one byte over the limit so an oversize file is recognised without loading all of it.
                $bytes = file_get_contents($file->path, false, null, 0, $max + 1);

                if ($bytes === false) {
                    $report['errors']++;

                    continue;
                }

                $result = $this->uploads->ingest($bytes, 'ftp', $file->account, $file->name, null);
            } catch (\Throwable $e) {
                $report['errors']++;
                Logging::warn('Sailwave pickup could not take ' . $file->name . ': ' . $e->getMessage());

                continue;
            }

            match ($result->outcome) {
                IngestResult::WAITING  => $this->arrived($result, $report),
                IngestResult::REJECTED => $this->rejected($result, $report),
                default                => $report['duplicates']++,
            };

            $report['taken']++;
            $this->moveAway($inbox, $file, hash('sha256', $bytes), $now);
        }

        $days                   = max(1, (int) $this->params->get('retention_days', 30));
        $report['purged_rows']  = $this->uploads->purgeOld($days);
        $report['purged_files'] = $this->purgeTaken($inbox, $days, $now);

        return $report;
    }

    /** @param array<string,int|string|null> $report */
    private function arrived(IngestResult $result, array &$report): void
    {
        // Automatic posting is for files that came by FTP; a person using the form is looking at it already.
        if ($this->uploads->autoPublish($result->uploadId)) {
            $report['auto_posted']++;
            $this->notifier->posted($result->uploadId, 'automatic', '');

            return;
        }

        $report['waiting']++;
        $this->notifier->arrived($result->uploadId, (int) $this->params->get('auto_post', 0) === 1);
    }

    /** @param array<string,int|string|null> $report */
    private function rejected(IngestResult $result, array &$report): void
    {
        $report['rejected']++;
        $this->notifier->rejected($result->uploadId);
    }

    /**
     * Moves a taken file to a dot-folder in the inbox root, which no FTP account can see. If that is not
     * possible the file stays; the next run sees an identical file and ignores it as a duplicate.
     */
    private function moveAway(string $inbox, InboxFile $file, string $sha, int $now): void
    {
        $safe = substr((string) preg_replace('/[^A-Za-z0-9._-]/', '_', $file->name), 0, 100);
        $dir  = rtrim($inbox, '/\\') . '/.taken/' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->account);

        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }

        $dest = $dir . '/' . gmdate('Ymd-His', $now) . '-' . substr($sha, 0, 8) . '-' . $safe;

        if (@rename($file->path, $dest)) {
            @touch($dest, $now); // The age of a taken file is counted from when it was taken.
        }
    }

    private function purgeTaken(string $inbox, int $days, int $now): int
    {
        $root = rtrim($inbox, '/\\') . '/.taken';
        $gone = 0;

        if (!is_dir($root)) {
            return 0;
        }

        foreach ((array) glob($root . '/*/*', GLOB_NOSORT) as $path) {
            if (is_file($path) && !is_link($path) && $now - (int) filemtime($path) > $days * 86400 && @unlink($path)) {
                $gone++;
            }
        }

        return $gone;
    }
}
