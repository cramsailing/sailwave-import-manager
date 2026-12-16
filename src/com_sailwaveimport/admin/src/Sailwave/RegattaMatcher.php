<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * Finds which regatta a file belongs to from each regatta's "match text".
 *
 * Only an unambiguous single match counts, because automatic posting relies on it.
 *
 * Regatta names repeat from year to year. A file whose event or venue name holds a year is matched
 * only within that season; a file without one only to the current season and later.
 */
final class RegattaMatcher
{
    /**
     * @param list<array{id:int,season:int,match_text:string}> $regattas  Of any season.
     *
     * @return int|null  The regatta id, or null when nothing matched or more than one did.
     */
    public function find(ParsedFile $file, array $regattas, int $currentSeason): ?int
    {
        if ($file->templateKind === ParsedFile::KIND_BLOG || !$file->hasEventName()) {
            return null;
        }

        $haystack = $file->matchHaystack();
        $year     = $file->year();
        $hits     = [];

        foreach ($regattas as $regatta) {
            if ($year !== null ? $regatta['season'] !== $year : $regatta['season'] < $currentSeason) {
                continue;
            }

            $needle = ParsedFile::normalise($regatta['match_text']);

            if ($needle !== '' && str_contains($haystack, $needle)) {
                $hits[] = $regatta['id'];
            }
        }

        return count($hits) === 1 ? $hits[0] : null;
    }
}
