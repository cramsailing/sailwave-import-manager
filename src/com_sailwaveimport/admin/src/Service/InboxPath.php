<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Decides whether a configured inbox folder is acceptable.
 *
 * The inbox must be an absolute path and must not be inside the web root, because
 * a file in a web-reachable folder could be fetched and run.
 */
final class InboxPath
{
    /**
     * @return string|null  A language key describing the problem, or null if the path is acceptable.
     */
    public static function problem(string $path, string $webRoot): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return null; // Not configured yet: the pickup simply does nothing.
        }

        if (!self::isAbsolute($path)) {
            return 'COM_SAILWAVEIMPORT_ERROR_INBOX_NOT_ABSOLUTE';
        }

        if (preg_grep('/^\.\.?$/', explode('/', str_replace('\\', '/', $path)))) {
            return 'COM_SAILWAVEIMPORT_ERROR_INBOX_DOTS';
        }

        $path    = self::normalise($path);
        $webRoot = self::normalise($webRoot);

        if ($path === $webRoot || str_starts_with($path . '/', $webRoot . '/')) {
            return 'COM_SAILWAVEIMPORT_ERROR_INBOX_IN_WEB_ROOT';
        }

        return null;
    }

    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1;
    }

    private static function normalise(string $path): string
    {
        return rtrim(preg_replace('~/+~', '/', str_replace('\\', '/', $path)), '/');
    }
}
