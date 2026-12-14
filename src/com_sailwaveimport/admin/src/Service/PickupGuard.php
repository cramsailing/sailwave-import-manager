<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Keeps two pickups from running at once, and spaces out the checks people start by hand.
 *
 * Both use dot-files in the inbox root, which the scanner skips and no FTP account can see. The lock is
 * an operating-system file lock, so it is let go when the run ends, even if PHP stops half way.
 */
final class PickupGuard
{
    public const LOCK = '.pickup.lock';
    public const MARK = '.pickup-checked';

    /** @var resource|null */
    private $handle = null;

    public function __construct(private readonly string $inbox)
    {
    }

    /**
     * True when this run may go ahead; false when another run holds the lock. If the lock file cannot be
     * opened at all, the run goes ahead unlocked, as before this guard existed, so a folder that is
     * readable but not writable still gets its files picked up.
     */
    public function acquire(): bool
    {
        if ($this->handle !== null) {
            return true;
        }

        $handle = @fopen($this->path(self::LOCK), 'c');

        if ($handle === false) {
            return true;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return false;
        }

        $this->handle = $handle;

        return true;
    }

    public function release(): void
    {
        if ($this->handle === null) {
            return;
        }

        flock($this->handle, LOCK_UN);
        fclose($this->handle);
        $this->handle = null;
    }

    /** The space between checks by hand, in seconds, from the option, kept within sensible bounds. */
    public static function manualGap(mixed $option): int
    {
        return min(3600, max(10, (int) $option));
    }

    /** Seconds until a check by hand is allowed again, or 0 when it is allowed now. */
    public function secondsUntilManual(int $gap, int $now): int
    {
        $mark = $this->path(self::MARK);
        clearstatcache(true, $mark);

        if (!is_file($mark)) {
            return 0;
        }

        $since = $now - (int) filemtime($mark);

        // A mark from the future (a clock change) is treated as just now.
        return max(0, $gap - max(0, $since));
    }

    /** Records that a check by hand started now. */
    public function markManual(int $now): void
    {
        $mark = $this->path(self::MARK);

        if (@touch($mark, $now)) {
            clearstatcache(true, $mark);
        }
    }

    private function path(string $name): string
    {
        return rtrim($this->inbox, '/\\') . '/' . $name;
    }
}
