<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * The checks every arriving file goes through, whether it came by FTP or the form.
 *
 * Rejects stop the file. Holds keep it from automatic posting. Warnings need a person's eye
 * and can be overridden. Info notes are only shown.
 */
final class CheckRunner
{
    /** Script hosts Sailwave's own templates load from. Anything else is flagged. */
    private const KNOWN_SCRIPT_HOSTS = [
        'ajax.googleapis.com',
        'code.jquery.com',
        'cdnjs.cloudflare.com',
        'cdn.jsdelivr.net',
    ];

    public function __construct(private readonly SailwaveParser $parser = new SailwaveParser())
    {
    }

    public function run(string $bytes, CheckOptions $options): CheckResult
    {
        $size = strlen($bytes);

        if ($size === 0) {
            return $this->rejected('empty', 'COM_SAILWAVEIMPORT_CHECK_EMPTY');
        }

        if ($size > $options->maxBytes) {
            return $this->rejected('too_large', 'COM_SAILWAVEIMPORT_CHECK_TOO_LARGE', [self::kb($size), self::kb($options->maxBytes)]);
        }

        if ($options->standings) {
            return $this->standings($bytes);
        }

        if (str_contains($bytes, "\0") || !preg_match('/<\s*(?:html|body|table|h[1-6]|div|style)\b/i', $bytes)) {
            return $this->rejected('not_html', 'COM_SAILWAVEIMPORT_CHECK_NOT_HTML');
        }

        $parsed = $this->parser->parse($bytes);

        if (!$parsed->isSailwave) {
            return new CheckResult($parsed, [new Finding(Finding::REJECT, 'not_sailwave', 'COM_SAILWAVEIMPORT_CHECK_NOT_SAILWAVE')]);
        }

        $f = [];

        $this->content($parsed, $f);
        $this->regatta($parsed, $options, $f);
        $this->status($parsed, $options, $f);

        return new CheckResult($parsed, $f);
    }

    /**
     * Season standings are whatever the scorer's spreadsheet saves, so they need not come from Sailwave
     * and nothing about events, races or "final" is asked of them.
     */
    private function standings(string $bytes): CheckResult
    {
        if (StandingsCsv::looksLikeHtml($bytes)) {
            if (str_contains($bytes, "\0")) {
                return $this->rejected('not_standings', 'COM_SAILWAVEIMPORT_CHECK_NOT_STANDINGS');
            }

            $parsed = $this->parser->parse($bytes);
            $f      = [];

            $this->unsafe($parsed, $f);

            if ($parsed->isSailwave && $parsed->raceTableCount > 0) {
                $f[] = new Finding(Finding::WARN, 'results_as_standings', 'COM_SAILWAVEIMPORT_CHECK_RESULTS_AS_STANDINGS');
            }

            return new CheckResult($parsed, $f);
        }

        if (StandingsCsv::parse($bytes) === null) {
            return $this->rejected('not_standings', 'COM_SAILWAVEIMPORT_CHECK_NOT_STANDINGS');
        }

        return new CheckResult(new ParsedFile(
            isSailwave: false,
            templateKind: StandingsCsv::KIND,
            charset: StandingsCsv::charset($bytes),
            title: '',
            event: '',
            venue: '',
            statusKind: '',
            statusText: '',
            fleets: [],
            raceCount: 0,
            raceTableCount: 0,
            summaryTableCount: 0,
            scriptHosts: [],
            inlineScripts: 0,
            unusualContent: [],
            savedFromBrowser: false,
        ), []);
    }

    /** @param list<Finding> $f */
    private function content(ParsedFile $p, array &$f): void
    {
        $this->unsafe($p, $f);

        if ($p->raceCount === 0) {
            $f[] = new Finding(Finding::WARN, 'no_races', 'COM_SAILWAVEIMPORT_CHECK_NO_RACES');
        }
    }

    /** @param list<Finding> $f */
    private function unsafe(ParsedFile $p, array &$f): void
    {
        if ($p->savedFromBrowser) {
            $f[] = new Finding(Finding::WARN, 'saved_page', 'COM_SAILWAVEIMPORT_CHECK_SAVED_PAGE');
        }

        if ($p->unusualContent !== []) {
            $f[] = new Finding(Finding::WARN, 'unusual_content', 'COM_SAILWAVEIMPORT_CHECK_UNUSUAL_CONTENT', [implode(', ', $p->unusualContent)]);
        }

        $strange = array_values(array_diff($p->scriptHosts, self::KNOWN_SCRIPT_HOSTS));

        if ($strange !== []) {
            $f[] = new Finding(Finding::WARN, 'unusual_script', 'COM_SAILWAVEIMPORT_CHECK_UNUSUAL_SCRIPT', [implode(', ', $strange)]);
        }
    }

    /** @param list<Finding> $f */
    private function regatta(ParsedFile $p, CheckOptions $o, array &$f): void
    {
        if ($p->templateKind === ParsedFile::KIND_BLOG) {
            $f[] = new Finding(Finding::WARN, 'blog_no_event', 'COM_SAILWAVEIMPORT_CHECK_BLOG_NO_EVENT');

            return;
        }

        $needle = ParsedFile::normalise((string) $o->matchText);

        if ($o->regattaName === null) {
            return; // No regatta chosen yet, so nothing to compare with.
        }

        $year = $p->year();

        if ($year !== null && $o->regattaSeason !== null && $year !== $o->regattaSeason) {
            $f[] = new Finding(Finding::WARN, 'year_mismatch', 'COM_SAILWAVEIMPORT_CHECK_YEAR_MISMATCH', [(string) $year, $o->regattaName, (string) $o->regattaSeason]);
        }

        if ($needle === '') {
            $f[] = new Finding(Finding::INFO, 'no_match_text', 'COM_SAILWAVEIMPORT_CHECK_NO_MATCH_TEXT', [$o->regattaName]);

            return;
        }

        if (!str_contains($p->matchHaystack(), $needle)) {
            $says = $p->event !== '' ? $p->event : ($p->venue !== '' ? $p->venue : $p->title);
            $f[] = new Finding(Finding::WARN, 'event_mismatch', 'COM_SAILWAVEIMPORT_CHECK_EVENT_MISMATCH', [$says, $o->regattaName]);
        }
    }

    /** @param list<Finding> $f */
    private function status(ParsedFile $p, CheckOptions $o, array &$f): void
    {
        if ($p->statusKind === '') {
            $f[] = new Finding(Finding::WARN, 'no_status', 'COM_SAILWAVEIMPORT_CHECK_NO_STATUS');
        } elseif ($p->statusKind === ParsedFile::STATUS_PROVISIONAL) {
            $f[] = new Finding(Finding::INFO, 'provisional', 'COM_SAILWAVEIMPORT_CHECK_PROVISIONAL', [$p->statusText]);
        }

        if ($o->currentRaceCount !== null && $p->raceCount < $o->currentRaceCount) {
            $f[] = new Finding(Finding::HOLD, 'fewer_races', 'COM_SAILWAVEIMPORT_CHECK_FEWER_RACES', [(string) $p->raceCount, (string) $o->currentRaceCount]);
        }

        $new = self::asOf($p->statusText);
        $now = $o->currentStatusText !== null ? self::asOf($o->currentStatusText) : null;

        if ($new !== null && $now !== null && $new < $now) {
            $f[] = new Finding(Finding::WARN, 'older_than_live', 'COM_SAILWAVEIMPORT_CHECK_OLDER_THAN_LIVE', [self::asOfText($p->statusText), self::asOfText((string) $o->currentStatusText)]);
        }

        if ($o->currentStatusKind === ParsedFile::STATUS_FINAL && $p->statusKind === ParsedFile::STATUS_PROVISIONAL) {
            $f[] = new Finding(Finding::HOLD, 'final_to_provisional', 'COM_SAILWAVEIMPORT_CHECK_FINAL_TO_PROVISIONAL');
        }
    }

    /** The time in a line such as "Results are final as of 9:30 on June 12, 2027", or null when it cannot be read. */
    private static function asOf(string $line): ?int
    {
        if (!preg_match('/(\d{1,2}):(\d{2})\s+on\s+(.+?)\s*$/u', $line, $m)) {
            return null;
        }

        $time = strtotime($m[3] . ' ' . $m[1] . ':' . $m[2] . ' UTC');

        return $time === false ? null : $time;
    }

    /** The part of the line after "as of", for showing to a person. */
    private static function asOfText(string $line): string
    {
        return trim((string) preg_replace('/^.*?\bas of\s+/iu', '', $line));
    }

    /** @param list<string> $params */
    private function rejected(string $code, string $message, array $params = []): CheckResult
    {
        return new CheckResult(null, [new Finding(Finding::REJECT, $code, $message, $params)]);
    }

    private static function kb(int $bytes): string
    {
        return (string) max(1, (int) ceil($bytes / 1024));
    }
}
