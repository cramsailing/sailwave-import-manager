<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Which season counts as current, and who may see an earlier one.
 *
 * The current season is public. Earlier seasons need the configured access level, so a
 * season becomes members-only by itself when a newer one starts, with nothing to move by hand.
 */
final class SeasonPolicy
{
    /**
     * @param list<int> $publishedSeasons Seasons that have at least one published regatta.
     */
    public static function currentSeason(int $configured, array $publishedSeasons, int $thisYear): int
    {
        if ($configured > 0) {
            return $configured;
        }

        return $publishedSeasons !== [] ? max($publishedSeasons) : $thisYear;
    }

    /**
     * @param list<int> $viewLevels The viewing access levels the user holds.
     */
    public static function canView(int $season, int $current, int $earlierLevel, array $viewLevels): bool
    {
        if ($season >= $current) {
            return true;
        }

        return in_array($earlierLevel, $viewLevels, true);
    }
}
