<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Looks in the inbox for files to take: one sub-folder per FTP account, files directly inside each.
 *
 * Nothing is followed or opened here. Links are skipped, so a link planted in an inbox cannot point
 * the pickup at some other file; names starting with a dot are skipped (the pickup keeps its own
 * dot-folder for files already taken); and a file changed within the wait time is left for the next run
 * because it may still be arriving.
 */
final class InboxScanner
{
    public const UNSTABLE = 'still arriving';
    public const LINK     = 'link';
    public const NOT_FILE = 'not a regular file';

    /**
     * A file left as still arriving also carries its modified time, so the caller can say when it will be ready.
     *
     * @return array{files:list<InboxFile>, skipped:list<array{path:string,reason:string,mtime?:int}>, problem:?string}
     */
    public function scan(string $inbox, int $waitSeconds, int $now, int $limit = 200): array
    {
        $out  = ['files' => [], 'skipped' => [], 'problem' => null];
        $root = $inbox === '' ? false : realpath($inbox);

        if ($root === false || !is_dir($root)) {
            $out['problem'] = 'missing';

            return $out;
        }

        foreach ($this->entries($root) as $account) {
            $dir = $root . '/' . $account;

            if (is_link($dir)) {
                $out['skipped'][] = ['path' => $dir, 'reason' => self::LINK];

                continue;
            }

            if (!is_dir($dir)) {
                continue; // Loose files in the inbox root belong to no sender and are ignored.
            }

            foreach ($this->entries($dir) as $name) {
                $path = $dir . '/' . $name;

                if (is_link($path)) {
                    $out['skipped'][] = ['path' => $path, 'reason' => self::LINK];

                    continue;
                }

                if (!is_file($path)) {
                    $out['skipped'][] = ['path' => $path, 'reason' => self::NOT_FILE];

                    continue;
                }

                $mtime = (int) filemtime($path);

                if ($now - $mtime < $waitSeconds) {
                    $out['skipped'][] = ['path' => $path, 'reason' => self::UNSTABLE, 'mtime' => $mtime];

                    continue;
                }

                $out['files'][] = new InboxFile($account, $path, $name, (int) filesize($path), $mtime);
            }
        }

        usort($out['files'], static fn (InboxFile $a, InboxFile $b) => [$a->mtime, $a->path] <=> [$b->mtime, $b->path]);
        $out['files'] = array_slice($out['files'], 0, max(1, $limit));

        return $out;
    }

    /** @return list<string> Names in a folder, without dot-names, in a stable order. */
    private function entries(string $dir): array
    {
        $names = @scandir($dir);

        if ($names === false) {
            return [];
        }

        $names = array_filter($names, static fn (string $n) => $n[0] !== '.');
        sort($names, SORT_STRING);

        return array_values($names);
    }
}
