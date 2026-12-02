<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/** A file waiting in an FTP account's inbox folder. */
final class InboxFile
{
    public function __construct(
        /** The sub-folder name, which identifies the sender. */
        public readonly string $account,
        public readonly string $path,
        public readonly string $name,
        public readonly int $size,
        public readonly int $mtime,
    ) {
    }
}
