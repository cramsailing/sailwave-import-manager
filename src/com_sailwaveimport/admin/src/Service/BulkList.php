<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Reads the list that goes with a bulk import: one line per results file, with its season, the
 * regatta's name and date, and the file's name. Other columns are ignored. No Joomla, so it can be tested.
 */
final class BulkList
{
    public const COLUMNS  = ['season', 'name', 'date', 'file'];
    public const MAX_ROWS = 1000;

    /**
     * @return array{error:?string, rows:list<array{line:int,season:int,name:string,date:string,file:string,kind:string,error:?string}>}
     *         `error` is a problem with the whole list; a row's `error` is a problem with that line.
     */
    public static function parse(string $csv): array
    {
        $csv = (string) preg_replace('/^\xEF\xBB\xBF/', '', $csv);

        // Spreadsheet programs do not always save UTF-8.
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $csv));
        rewind($stream);

        $first     = (string) strtok($csv, "\r\n");
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header    = fgetcsv($stream, null, $delimiter, '"', '') ?: [];
        $columns   = array_flip(array_map(static fn ($h) => strtolower(trim((string) $h)), $header));

        if (array_diff(self::COLUMNS, array_keys($columns)) !== []) {
            return ['error' => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_COLUMNS', 'rows' => []];
        }

        $rows = [];
        $line = 1;

        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $line++;

            if (trim(implode('', array_map('strval', $cells))) === '') {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                return ['error' => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_TOO_MANY', 'rows' => []];
            }

            $get    = static fn (string $c): string => trim((string) ($cells[$columns[$c]] ?? ''));
            $season = ctype_digit($get('season')) ? (int) $get('season') : 0;
            $name   = $get('name');
            $date   = self::date($get('date'));
            $file   = $get('file');
            // Optional column: blank or missing means a regatta.
            $kind   = isset($columns['type']) && $get('type') !== '' ? strtolower($get('type')) : 'regatta';
            $error  = match (true) {
                $season < 1990 || $season > 2200 => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_SEASON',
                $name === '' || mb_strlen($name) > 255 => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_NAME',
                $date === null => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_DATE',
                !self::safeFile($file) => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_FILE_NAME',
                $kind !== 'regatta' && $kind !== 'standings' => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_TYPE',
                default => null,
            };

            $rows[] = ['line' => $line, 'season' => $season, 'name' => $name, 'date' => (string) $date, 'file' => $file, 'kind' => $kind, 'error' => $error];
        }

        return $rows === [] ? ['error' => 'COM_SAILWAVEIMPORT_IMPORT_ERROR_EMPTY', 'rows' => []] : ['error' => null, 'rows' => $rows];
    }

    /** Year-month-day, or month/day/year as a spreadsheet program often rewrites it. */
    public static function date(string $text): ?string
    {
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m)) {
            [, $y, $mon, $day] = $m;
        } elseif (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4}|\d{2})$~', $text, $m)) {
            [, $mon, $day, $y] = $m;
            $y = strlen($y) === 2 ? '20' . $y : $y;
        } else {
            return null;
        }

        return checkdate((int) $mon, (int) $day, (int) $y) ? sprintf('%04d-%02d-%02d', $y, $mon, $day) : null;
    }

    /** A results file inside the upload: relative, no climbing out, .htm or .html. */
    public static function safeFile(string $file): bool
    {
        return preg_match('~\.html?$~i', $file) === 1
            && !str_starts_with($file, '/')
            && !str_contains($file, '\\')
            && !str_contains($file, "\0")
            && !in_array('..', explode('/', $file), true);
    }

    /** The first of word, word-2, word-3 ... that is not taken. */
    public static function freeAlias(string $alias, array $taken): string
    {
        $try = $alias;

        for ($n = 2; in_array($try, $taken, true); $n++) {
            $try = $alias . '-' . $n;
        }

        return $try;
    }
}
