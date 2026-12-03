<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

/**
 * Makes the component's own warnings land in a log file (Joomla's logs folder, com_sailwaveimport.php).
 * Without this, a failed email or a file the pickup could not take is dropped without a trace.
 */
final class Logging
{
    public const CATEGORY = 'com_sailwaveimport';

    private static bool $ready = false;

    public static function register(): void
    {
        if (self::$ready) {
            return;
        }

        Log::addLogger(['text_file' => 'com_sailwaveimport.php'], Log::WARNING | Log::ERROR, [self::CATEGORY]);
        self::$ready = true;
    }

    public static function warn(string $message): void
    {
        self::register();
        Log::add($message, Log::WARNING, self::CATEGORY);
    }
}
