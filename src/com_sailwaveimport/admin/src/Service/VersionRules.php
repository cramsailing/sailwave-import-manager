<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Who may take down, put back and delete a stored version, and when.
 *
 * Each method returns null when the action is allowed, or the language key of the reason it is not.
 * Kept free of the database so the rules can be tested on their own.
 */
final class VersionRules
{
    public const WAITING   = 'waiting';
    public const CURRENT   = 'current';
    public const REPLACED  = 'replaced';
    public const REJECTED  = 'rejected';
    public const WITHDRAWN = 'withdrawn';

    /**
     * States an identical new file is matched against. A taken-down file is among them, so sending
     * the same file again is "already received" and is never posted again without a person.
     */
    public const DUPLICATE_STATES = [self::WAITING, self::CURRENT, self::REJECTED, self::WITHDRAWN];

    /** States a person who may post can preview. Rejected files are never served. */
    public const PREVIEW_STATES = [self::WAITING, self::CURRENT, self::REPLACED, self::WITHDRAWN];

    /** Only the live version can be taken down, and the person has to confirm it. */
    public static function takeDown(string $state, bool $confirmed): ?string
    {
        if ($state !== self::CURRENT) {
            return 'COM_SAILWAVEIMPORT_ERROR_NOT_LIVE';
        }

        return $confirmed ? null : 'COM_SAILWAVEIMPORT_ERROR_CONFIRM_TAKE_DOWN';
    }

    /**
     * Putting a stored version back on the site.
     *
     * - A replaced version: a person who may post can undo the latest replacement; older ones need manage.
     * - A taken-down version: a person who may post can put back the latest one while nothing else is
     *   live; anything else (an older one, or replacing what is live now) needs manage.
     *
     * @param bool $isLatest   True when it is the most recent version in its state for that regatta.
     * @param bool $liveExists True when the regatta has a live version now.
     */
    public static function putBack(string $state, bool $isLatest, bool $liveExists, bool $canManage): ?string
    {
        if ($state === self::REPLACED) {
            return $canManage || $isLatest ? null : 'COM_SAILWAVEIMPORT_ERROR_RESTORE_OLDER';
        }

        if ($state === self::WITHDRAWN) {
            return $canManage || ($isLatest && !$liveExists) ? null : 'COM_SAILWAVEIMPORT_ERROR_PUT_BACK_NEEDS_MANAGE';
        }

        return 'COM_SAILWAVEIMPORT_ERROR_NOT_RESTORABLE';
    }

    /**
     * Permanently deleting a stored version. Manage permission only, confirmed, and never the live one:
     * that is taken down first, so the public page never loses its file without a take-down on record.
     */
    public static function delete(string $state, bool $canManage, bool $confirmed): ?string
    {
        if (!$canManage) {
            return 'COM_SAILWAVEIMPORT_ERROR_DELETE_NEEDS_MANAGE';
        }

        if ($state === self::CURRENT) {
            return 'COM_SAILWAVEIMPORT_ERROR_DELETE_LIVE';
        }

        if (!in_array($state, [self::WAITING, self::REPLACED, self::REJECTED, self::WITHDRAWN], true)) {
            return 'COM_SAILWAVEIMPORT_ERROR_NOT_FOUND';
        }

        return $confirmed ? null : 'COM_SAILWAVEIMPORT_ERROR_CONFIRM_DELETE';
    }
}
