<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;

/** What happened to an arriving file. */
final class IngestResult
{
    public const WAITING   = 'waiting';
    public const REJECTED  = 'rejected';
    public const DUPLICATE = 'duplicate';

    /** @param list<Finding> $findings */
    public function __construct(
        public readonly string $outcome,
        public readonly int $uploadId,
        public readonly ?int $regattaId,
        public readonly array $findings,
    ) {
    }
}
