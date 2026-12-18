<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/** What the checks need to know besides the file itself. */
final class CheckOptions
{
    public function __construct(
        /** Largest accepted file, in bytes. */
        public readonly int $maxBytes,
        /** The regatta the file is meant for, if known. */
        public readonly ?string $regattaName = null,
        public readonly ?string $matchText = null,
        /** The version now live for that regatta, if any. */
        public readonly ?int $currentRaceCount = null,
        public readonly ?string $currentStatusKind = null,
        /** The "as of" line of that live version, for telling whether a new file is older. */
        public readonly ?string $currentStatusText = null,
        public readonly ?int $regattaSeason = null,
        /** The file is meant for a season standings entry, not a regatta. */
        public readonly bool $standings = false,
    ) {
    }
}
