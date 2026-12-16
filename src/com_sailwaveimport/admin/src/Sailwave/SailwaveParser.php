<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * Reads the facts the checks and the summary need from a Sailwave results file.
 *
 * The file itself is never changed. This works on a decoded copy.
 */
final class SailwaveParser
{
    private const FALLBACK_CHARSET = 'Windows-1252';

    private const UNUSUAL_TAGS = ['form', 'iframe', 'frame', 'object', 'embed', 'applet', 'base'];

    /** The file as UTF-8, with its own charset declaration removed. */
    public function decode(string $bytes): string
    {
        // Left in, the declaration makes some libxml versions decode the text a second time,
        // turning an accented letter into two wrong characters.
        return (string) preg_replace('/<meta\b[^>]*\bcharset\s*=[^>]*>/i', '', $this->toUtf8($bytes, $this->declaredCharset($bytes)));
    }

    public function parse(string $bytes): ParsedFile
    {
        $charset = $this->declaredCharset($bytes);
        $utf8    = $this->decode($bytes);

        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $utf8, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xp = new \DOMXPath($dom);

        $summaryTables = $xp->query("//table[" . self::hasClass('summarytable') . "]")->length;
        $raceTables    = $xp->query("//table[" . self::hasClass('racetable') . "]")->length;
        $hasSeries     = $xp->query("//*[" . self::hasClass('seriestitle') . "]")->length > 0;
        $isSailwave    = (($summaryTables + $raceTables) > 0 && ($hasSeries || $summaryTables > 0)) || $this->isOlderSailwave($xp);

        [$statusKind, $statusText] = $this->status($xp);
        $fleets = $this->fleets($xp);

        $sailed = array_filter(array_column($fleets, 'sailed'), static fn ($n) => $n !== null);
        $races  = $sailed !== [] ? max($sailed) : $raceTables;

        [$hosts, $inline] = $this->scripts($xp);

        return new ParsedFile(
            isSailwave: $isSailwave,
            templateKind: $this->kind($utf8, $xp, $isSailwave),
            charset: $charset ?? '',
            title: $this->text($xp, '//title'),
            event: $this->text($xp, '(//h1)[1]'),
            venue: $this->text($xp, '(//h2)[1]'),
            statusKind: $statusKind,
            statusText: $statusText,
            fleets: $fleets,
            raceCount: (int) $races,
            raceTableCount: $raceTables,
            summaryTableCount: $summaryTables,
            scriptHosts: $hosts,
            inlineScripts: $inline,
            unusualContent: $this->unusual($xp),
            savedFromBrowser: (bool) preg_match('/^\s*(?:<!doctype[^>]*>\s*)?<!--\s*saved from url=/i', substr($bytes, 0, 1024)),
        );
    }

    /**
     * Versions 1.x and 2.0 have none of today's table classes. 1.x names its results tables
     * "sailwave" and the version; 2.0 says so in the generator tag, and a 2.0 page pasted into
     * another page keeps only its "rank" and "nett" columns.
     */
    private function isOlderSailwave(\DOMXPath $xp): bool
    {
        $lower = static fn (string $node): string => "translate($node, 'SAILWVE', 'sailwve')";

        return $xp->query('//table[starts-with(' . $lower('@name') . ", 'sailwave')]")->length > 0
            || $xp->query('//table[.//col[' . self::hasClass('rank') . '] and .//col[' . self::hasClass('nett') . ']]')->length > 0
            || ($xp->query('//meta[@name="generator" and starts-with(' . $lower('@content') . ", 'sailwave')]")->length > 0
                && $xp->query('//table//th')->length > 0);
    }

    private static function hasClass(string $class): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' " . $class . " ')";
    }

    private function declaredCharset(string $bytes): ?string
    {
        if (preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*([A-Za-z0-9_\-:.]+)/i', substr($bytes, 0, 8192), $m)) {
            return $m[1];
        }

        return null;
    }

    private function toUtf8(string $bytes, ?string $charset): string
    {
        foreach (array_filter([$charset, self::FALLBACK_CHARSET]) as $candidate) {
            if (strcasecmp($candidate, 'utf-8') === 0) {
                if (mb_check_encoding($bytes, 'UTF-8')) {
                    return $bytes;
                }

                continue; // Declared UTF-8 but is not: try the fallback.
            }

            try {
                return mb_convert_encoding($bytes, 'UTF-8', $candidate);
            } catch (\ValueError) {
                // Unknown charset name: try the fallback.
            }
        }

        return mb_convert_encoding($bytes, 'UTF-8', 'ISO-8859-1');
    }

    private function text(\DOMXPath $xp, string $query): string
    {
        $nodes = $xp->query($query);

        return $nodes !== false && $nodes->length > 0 ? $this->clean($nodes->item(0)->textContent) : '';
    }

    private function clean(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));
    }

    /** @return array{0:string,1:string} */
    private function status(\DOMXPath $xp): array
    {
        $line = $this->text($xp, "(//*[" . self::hasClass('seriestitle') . "])[1]");

        if (preg_match('/^results\s+(?:are|is)\s+(final|provisional)\b\s*(.*)$/i', $line, $m)) {
            return [strtolower($m[1]), $line];
        }

        return ['', $line];
    }

    /** @return list<array{name:string,id:string,sailed:?int,entries:?int}> */
    private function fleets(\DOMXPath $xp): array
    {
        $fleets = [];

        foreach ($xp->query("//*[" . self::hasClass('summarytitle') . "]") as $title) {
            $caption = $xp->query("following-sibling::*[1][" . self::hasClass('summarycaption') . "]", $title)->item(0);
            $text    = $caption ? $this->clean($caption->textContent) : '';

            $fleets[] = [
                'name'    => $this->clean($title->textContent),
                'id'      => $title instanceof \DOMElement ? $title->getAttribute('id') : '',
                'sailed'  => preg_match('/\bSailed:\s*(\d+)/i', $text, $m) ? (int) $m[1] : null,
                'entries' => preg_match('/\bEntries:\s*(\d+)/i', $text, $m) ? (int) $m[1] : null,
            ];
        }

        return $fleets;
    }

    private function kind(string $utf8, \DOMXPath $xp, bool $isSailwave): string
    {
        if (!$isSailwave) {
            return ParsedFile::KIND_UNKNOWN;
        }

        if (!preg_match('/<(?:html|body)\b/i', $utf8)) {
            return ParsedFile::KIND_BLOG;
        }

        return $xp->query("//table[" . self::hasClass('headertable') . "]")->length > 0
            ? ParsedFile::KIND_V2
            : ParsedFile::KIND_RESULTS;
    }

    /** @return array{0:list<string>,1:int} */
    private function scripts(\DOMXPath $xp): array
    {
        $hosts  = [];
        $inline = 0;

        foreach ($xp->query('//script') as $script) {
            $src = $script instanceof \DOMElement ? trim($script->getAttribute('src')) : '';

            if ($src === '') {
                $inline++;

                continue;
            }

            $host    = parse_url(str_starts_with($src, '//') ? 'https:' . $src : $src, PHP_URL_HOST);
            $hosts[] = is_string($host) && $host !== '' ? strtolower($host) : '(relative or unreadable)';
        }

        return [array_values(array_unique($hosts)), $inline];
    }

    /** @return list<string> */
    private function unusual(\DOMXPath $xp): array
    {
        $found = [];

        foreach (self::UNUSUAL_TAGS as $tag) {
            if ($xp->query('//' . $tag)->length > 0) {
                $found[] = $tag;
            }
        }

        if ($xp->query("//meta[translate(@http-equiv,'REFSH','refsh')='refresh']")->length > 0) {
            $found[] = 'meta refresh';
        }

        return $found;
    }
}
