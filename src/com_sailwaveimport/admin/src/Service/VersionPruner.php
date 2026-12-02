<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/** Decides which replaced versions to drop so a regatta keeps only as many as the option allows. */
final class VersionPruner
{
    /**
     * @param list<int> $replacedNewestFirst Ids of replaced versions, newest first.
     * @param int       $keepTotal           Versions kept per regatta, counting the live one.
     *
     * @return list<int> Ids to delete.
     */
    public static function idsToDelete(array $replacedNewestFirst, int $keepTotal): array
    {
        $keepReplaced = max(0, $keepTotal - 1);

        return array_values(array_slice($replacedNewestFirst, $keepReplaced));
    }
}
