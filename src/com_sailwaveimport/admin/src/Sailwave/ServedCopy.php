<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * Builds the copy of a stored file that is sent to the browser.
 *
 * The stored bytes are never changed. The served copy gets one small script before </body>
 * (or at the end), a blog-template fragment is wrapped in a minimal page so it can be framed, and
 * standings stored as CSV are made into a page (in UTF-8). Otherwise only ASCII is added, so the file's own character set is left alone.
 */
final class ServedCopy
{
    private const FALLBACK_CHARSET = 'windows-1252';

    public static function contentType(string $charset): string
    {
        $charset = preg_match('/^[A-Za-z0-9_\-:.]{1,40}$/', $charset) ? $charset : self::FALLBACK_CHARSET;

        return 'text/html; charset=' . $charset;
    }

    public static function build(string $bytes, string $templateKind, string $charset): string
    {
        if (preg_match('/^utf-?(16|32)/i', $charset)) {
            return $bytes; // Not ASCII-compatible: serve untouched, without the sizing script.
        }

        $script = "<script>\n" . self::script() . "</script>\n";

        // Season standings kept as CSV: the page is built here, and everything from the file is escaped.
        if ($templateKind === StandingsCsv::KIND) {
            $page = StandingsCsv::page($bytes);
            $at   = (int) strripos($page, '</body>');

            return substr($page, 0, $at) . $script . substr($page, $at);
        }

        if ($templateKind === ParsedFile::KIND_BLOG && !preg_match('/<html\b/i', $bytes)) {
            return "<!doctype html>\n<html>\n<head>\n<meta name=\"viewport\" content=\"width=device-width\">\n</head>\n<body>\n"
                . $bytes . "\n" . $script . "</body>\n</html>\n";
        }

        $at = strripos($bytes, '</body>');

        if ($at === false) {
            return $bytes . "\n" . $script;
        }

        return substr($bytes, 0, $at) . $script . substr($bytes, $at);
    }

    public static function script(): string
    {
        static $cache = null;

        return $cache ??= (string) file_get_contents(__DIR__ . '/served-copy.js');
    }
}
