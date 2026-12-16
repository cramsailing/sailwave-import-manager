<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/** What a visitor typed in the search box, and where it shows in a file's text. */
final class SearchTerms
{
    public const MIN_LENGTH = 2;

    private const MAX_WORDS  = 8;
    private const MAX_LENGTH = 100;

    /**
     * The words to look for, all of which must match. Empty when there is nothing long enough to search for.
     *
     * @return list<string>
     */
    public static function words(string $query): array
    {
        $query = mb_substr(mb_scrub($query, 'UTF-8'), 0, self::MAX_LENGTH, 'UTF-8');
        $words = preg_split('/[\s\x{00A0}]+/u', mb_strtolower($query, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);

        foreach ($words as $word) {
            if (mb_strlen($word, 'UTF-8') >= self::MIN_LENGTH) {
                return $words;
            }
        }

        return [];
    }

    /** A LIKE pattern that finds the word anywhere, with its own wildcards taken literally. */
    public static function like(string $word): string
    {
        return '%' . addcslashes($word, '\\%_') . '%';
    }

    /**
     * The lines to show under a result: those holding the most of the words, in file order.
     *
     * @param list<string> $words
     *
     * @return list<string>
     */
    public static function matchingLines(string $text, array $words, int $limit = 3): array
    {
        $best  = 0;
        $lines = [];

        foreach (explode("\n", $text) as $line) {
            $hits = count(array_filter($words, static fn (string $w): bool => mb_stripos($line, $w, 0, 'UTF-8') !== false));

            if ($hits === 0 || $hits < $best) {
                continue;
            }

            if ($hits > $best) {
                $best  = $hits;
                $lines = [];
            }

            if (count($lines) < $limit && !in_array($line, $lines, true)) {
                $lines[] = mb_strimwidth($line, 0, 200, '…', 'UTF-8');
            }
        }

        return $lines;
    }
}
