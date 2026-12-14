<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

/**
 * Sorts the regattas under On the site by what the people posting may need to do, not by date alone.
 * Pure, so it can be tested without Joomla.
 *
 * - attention: taken down, provisional, or changed while an earlier version can still be put back.
 *   These stay until they settle: final, and unchanged for the settle period.
 * - recent: held or posted within the recent period, newest first.
 * - next: the next few regattas still to come, soonest first.
 * - earlier: the rest of the season so far, newest first (shown folded).
 * - later: regattas further ahead, soonest first (shown folded).
 */
final class OnSiteGroups
{
    public const NEXT_SHOWN = 2;

    /** Earlier versions listed under a regatta before the rest go behind Show all. */
    public const VERSIONS_SHOWN = 3;

    public static function recentDays(mixed $option): int
    {
        return min(120, max(1, (int) $option));
    }

    public static function settleDays(mixed $option): int
    {
        return min(60, max(0, (int) $option));
    }

    /**
     * @param list<object> $rows  From UploadService::regattas(): regatta_date, current_id, current_summary,
     *                            current_decided, previous_id, withdrawn_id.
     * @param string       $today 'Y-m-d', in the same clock as regatta_date.
     * @param int          $now   Unix time, to compare with current_decided (stored as UTC).
     *
     * @return array{attention:list<object>, recent:list<object>, next:list<object>, earlier:list<object>, later:list<object>}
     */
    public static function group(array $rows, string $today, int $now, int $recentDays, int $settleDays): array
    {
        $out = ['attention' => [], 'recent' => [], 'next' => [], 'earlier' => [], 'later' => []];

        $recentFrom = gmdate('Y-m-d', (int) strtotime($today . ' UTC') - $recentDays * 86400);
        $upcoming   = [];

        foreach ($rows as $r) {
            $date    = substr((string) $r->regatta_date, 0, 10);
            $changed = self::time($r->current_decided ?? null);
            $age     = $changed === null ? null : $now - $changed;

            if (self::needsALook($r, $age, $settleDays)) {
                $out['attention'][] = $r;
            } elseif ($date > $today && !$r->current_id && !$r->withdrawn_id) {
                $upcoming[] = $r;
            } elseif ($date >= $recentFrom || ($age !== null && $age <= $recentDays * 86400)) {
                $out['recent'][] = $r;
            } else {
                $out['earlier'][] = $r;
            }
        }

        $newestFirst = static fn (object $a, object $b): int => [substr((string) $b->regatta_date, 0, 10), (int) $b->id] <=> [substr((string) $a->regatta_date, 0, 10), (int) $a->id];
        $soonest     = static fn (object $a, object $b): int => [substr((string) $a->regatta_date, 0, 10), (int) $a->id] <=> [substr((string) $b->regatta_date, 0, 10), (int) $b->id];

        usort($out['attention'], $newestFirst);
        usort($out['recent'], $newestFirst);
        usort($out['earlier'], $newestFirst);
        usort($upcoming, $soonest);

        $out['next']  = array_slice($upcoming, 0, self::NEXT_SHOWN);
        $out['later'] = array_slice($upcoming, self::NEXT_SHOWN);

        return $out;
    }

    private static function needsALook(object $r, ?int $age, int $settleDays): bool
    {
        if (!$r->current_id) {
            return (bool) $r->withdrawn_id;
        }

        $summary = is_string($r->current_summary ?? null) ? (json_decode($r->current_summary, true) ?: []) : [];

        if (($summary['statusKind'] ?? '') === 'provisional') {
            return true;
        }

        // Just replaced: the old one can still be put back, so keep it in view until it settles.
        return $r->previous_id && $age !== null && $age < $settleDays * 86400;
    }

    private static function time(mixed $utc): ?int
    {
        if (!is_string($utc) || $utc === '' || str_starts_with($utc, '0000')) {
            return null;
        }

        $t = strtotime($utc . ' UTC');

        return $t === false ? null : $t;
    }
}
