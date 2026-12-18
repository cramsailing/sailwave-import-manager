<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * Season standings saved from a spreadsheet as CSV, read into tables and shown as a page.
 *
 * A blank line starts a new table. A line with only one filled cell is a heading for the table that
 * follows. The first other line of a table holds the column titles. Columns that are empty in a whole
 * table are dropped. Every cell is shown as text. No Joomla, so it can be tested.
 */
final class StandingsCsv
{
    /** Stored as the upload's template kind. */
    public const KIND = 'csv';

    /** Raise when the page built from the same file changes, so browsers load it afresh. */
    public const PAGE_VERSION = 2;

    public const MAX_ROWS    = 5000;
    public const MAX_COLUMNS = 40;

    /** A spreadsheet's web page export starts with a tag; a CSV file does not. */
    public static function looksLikeHtml(string $bytes): bool
    {
        return str_starts_with(ltrim((string) preg_replace('/^\xEF\xBB\xBF/', '', $bytes)), '<');
    }

    public static function charset(string $bytes): string
    {
        return mb_check_encoding($bytes, 'UTF-8') ? 'utf-8' : 'windows-1252';
    }

    /**
     * @return list<array{headings:list<string>,columns:list<string>,rows:list<list<string>>}>|null
     *         Null when the file is not readable CSV holding at least one table with a row under its titles.
     */
    public static function parse(string $bytes): ?array
    {
        if ($bytes === '' || str_contains($bytes, "\0")) {
            return null;
        }

        $text = self::utf8($bytes);

        // A workbook or other binary file saved under a .csv name.
        if (preg_match('/[\x01-\x08\x0B\x0E-\x1F]/', $text)) {
            return null;
        }

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $text));
        rewind($stream);

        $delimiter = self::delimiter($text);
        $blocks    = [];
        $block     = [];
        $count     = 0;

        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $cells = array_map(static fn ($c): string => trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $c)), $cells);

            if (implode('', $cells) === '') {
                if ($block !== []) {
                    $blocks[] = $block;
                    $block    = [];
                }

                continue;
            }

            while ($cells !== [] && end($cells) === '') {
                array_pop($cells);
            }

            if (++$count > self::MAX_ROWS || count($cells) > self::MAX_COLUMNS) {
                return null;
            }

            $block[] = $cells;
        }

        if ($block !== []) {
            $blocks[] = $block;
        }

        $tables   = [];
        $headings = [];

        foreach ($blocks as $lines) {
            while ($lines !== [] && self::filled($lines[0]) === 1) {
                $headings[] = implode('', array_shift($lines));
            }

            if ($lines === []) {
                continue; // Only headings: they belong to the next table.
            }

            $columns = array_shift($lines);
            $tables[] = self::table($headings, $columns, $lines);
            $headings = [];
        }

        $hasRows = array_filter($tables, static fn (array $t): bool => $t['rows'] !== []);

        return $hasRows === [] ? null : $tables;
    }

    /** The words of the standings, one line per row, for searching. */
    public static function searchText(string $bytes): string
    {
        $lines = [];

        foreach (self::parse($bytes) ?? [] as $table) {
            array_push($lines, ...$table['headings']);
            $lines[] = implode(' ', $table['columns']);

            foreach ($table['rows'] as $row) {
                $lines[] = implode(' ', $row);
            }
        }

        return implode("\n", array_filter(array_map('trim', $lines)));
    }

    /** A complete page, in UTF-8. Everything from the file is escaped. */
    public static function page(string $bytes): string
    {
        $e    = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = '';

        foreach (self::parse($bytes) ?? [] as $table) {
            $body .= "<section>\n";

            foreach ($table['headings'] as $heading) {
                $body .= '<h2>' . $e($heading) . "</h2>\n";
            }

            $class = array_map(static function (int $i) use ($table): string {
                $values = array_filter(array_column($table['rows'], $i), static fn (string $v): bool => $v !== '');

                return $values !== [] && array_filter($values, static fn (string $v): bool => !is_numeric($v)) === []
                    ? ' class="num"' : '';
            }, array_keys($table['columns']));

            // summarytable is what the sizing script measures, so a wide table can be scrolled.
            $body .= '<table class="summarytable">' . "\n<thead><tr>";

            foreach ($table['columns'] as $i => $column) {
                $body .= '<th' . $class[$i] . '>' . $e($column) . '</th>';
            }

            $body .= "</tr></thead>\n<tbody>\n";

            foreach ($table['rows'] as $row) {
                $body .= '<tr>';

                foreach ($row as $i => $cell) {
                    $body .= '<td' . $class[$i] . '>' . $e($cell) . '</td>';
                }

                $body .= "</tr>\n";
            }

            $body .= "</tbody>\n</table>\n</section>\n";
        }

        return "<!doctype html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n"
            . "<meta name=\"viewport\" content=\"width=device-width\">\n<style>\n"
            . "body{margin:8px;font:16px/1.4 system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#1d2733;background:#fff}\n"
            . "h2{font-size:1.2rem;margin:0 0 .4em}\n"
            // Tables sit side by side while there is room for them, and stack on a narrow screen.
            . "main{display:flex;flex-wrap:wrap;align-items:flex-start;gap:.5rem 1.5rem}\n"
            . "table{border-collapse:collapse;margin:0 0 1em;min-width:16rem}\n"
            . "th,td{padding:.35em .6em;text-align:left;border-bottom:1px solid #d9dee5;white-space:nowrap}\n"
            . "thead th{border-bottom:2px solid #8a96a8}tbody tr:nth-child(even){background:#f4f6f9}\n"
            . ".num{text-align:right;font-variant-numeric:tabular-nums}\n"
            . "</style>\n</head>\n<body>\n<main>\n" . $body . "</main>\n</body>\n</html>\n";
    }

    private static function utf8(string $bytes): string
    {
        $bytes = (string) preg_replace('/^\xEF\xBB\xBF/', '', $bytes);

        return mb_check_encoding($bytes, 'UTF-8') ? $bytes : mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
    }

    /** Comma or semicolon, whichever the first few lines use more: a heading line may hold neither. */
    private static function delimiter(string $text): string
    {
        $start = implode("\n", array_slice(preg_split('/\R/', $text, 21) ?: [], 0, 20));

        return substr_count($start, ';') > substr_count($start, ',') ? ';' : ',';
    }

    /** @param list<string> $cells */
    private static function filled(array $cells): int
    {
        return count(array_filter($cells, static fn (string $c): bool => $c !== ''));
    }

    /**
     * @param list<string>       $headings
     * @param list<string>       $columns
     * @param list<list<string>> $rows
     *
     * @return array{headings:list<string>,columns:list<string>,rows:list<list<string>>}
     */
    private static function table(array $headings, array $columns, array $rows): array
    {
        $width = max(count($columns), ...array_map('count', $rows ?: [[]]));
        $keep  = [];

        for ($i = 0; $i < $width; $i++) {
            $used = ($columns[$i] ?? '') !== '' || array_filter(array_column($rows, $i), static fn (string $v): bool => $v !== '') !== [];

            if ($used) {
                $keep[] = $i;
            }
        }

        $pick = static fn (array $cells): array => array_map(static fn (int $i): string => $cells[$i] ?? '', $keep);

        return ['headings' => $headings, 'columns' => $pick($columns), 'rows' => array_map($pick, $rows)];
    }
}
