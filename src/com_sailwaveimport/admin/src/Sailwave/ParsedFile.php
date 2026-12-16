<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * What the parser learned about a file. Plain data, JSON-friendly.
 */
final class ParsedFile
{
    public const KIND_V2      = 'results_v2';
    public const KIND_RESULTS = 'results';
    public const KIND_BLOG    = 'blog';
    public const KIND_UNKNOWN = 'unknown';

    public const STATUS_FINAL       = 'final';
    public const STATUS_PROVISIONAL = 'provisional';

    /**
     * @param list<array{name:string,id:string,sailed:?int,entries:?int}> $fleets
     * @param list<string> $scriptHosts     Hosts of external scripts, lower case.
     * @param list<string> $unusualContent  Tags Sailwave does not produce (form, iframe ...).
     */
    public function __construct(
        public readonly bool $isSailwave,
        public readonly string $templateKind,
        public readonly string $charset,
        public readonly string $title,
        public readonly string $event,
        public readonly string $venue,
        public readonly string $statusKind,
        public readonly string $statusText,
        public readonly array $fleets,
        public readonly int $raceCount,
        public readonly int $raceTableCount,
        public readonly int $summaryTableCount,
        public readonly array $scriptHosts,
        public readonly int $inlineScripts,
        public readonly array $unusualContent,
        public readonly bool $savedFromBrowser,
    ) {
    }

    /** A full page carries the event name; the blog fragment does not. */
    public function hasEventName(): bool
    {
        return $this->event !== '' || $this->venue !== '' || $this->title !== '';
    }

    /**
     * The year the event or venue name holds, or null. The page title is left out: it can carry a
     * different year from the event's. Two different years, as in "2026-2027", count as none.
     */
    public function year(): ?int
    {
        preg_match_all('/(?<!\d)(?:19|20)\d\d(?!\d)/', $this->event . ' | ' . $this->venue, $m);
        $years = array_unique($m[0]);

        return count($years) === 1 ? (int) reset($years) : null;
    }

    /** Text the regatta match is made against, whitespace and case normalised. */
    public function matchHaystack(): string
    {
        return self::normalise($this->event . ' | ' . $this->venue . ' | ' . $this->title);
    }

    public static function normalise(string $text): string
    {
        $text = str_replace("\u{00A0}", ' ', $text);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)), 'UTF-8');
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
