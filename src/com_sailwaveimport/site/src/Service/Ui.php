<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\Document;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Small helpers shared by the front-end management screens. */
final class Ui
{
    /** Loads the stylesheet and sets the accent colour from the options. */
    public static function load(Document $document): void
    {
        $document->getWebAssetManager()->useStyle('com_sailwaveimport.ui');

        $accent = (string) ComponentHelper::getParams('com_sailwaveimport')->get('ui_accent', '');

        // Only a plain hex colour is ever written into the page.
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $document->getWebAssetManager()->addInlineStyle('.swi{--swi-accent:' . $accent . ';}');
        }
    }

    /** "3 hours ago" for a stored UTC time, with the full date for a tooltip. */
    public static function ago(?string $utc): string
    {
        if (!$utc) {
            return '';
        }

        return '<span title="' . htmlspecialchars((string) HTMLHelper::_('date', $utc, Text::_('DATE_FORMAT_LC5')), ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars((string) HTMLHelper::_('date.relative', $utc), ENT_QUOTES, 'UTF-8') . '</span>';
    }

    /** @return array<string,mixed> Decoded summary JSON, or an empty array. */
    public static function summary(?string $json): array
    {
        return $json ? (json_decode($json, true) ?: []) : [];
    }

    /** The worst severity in a stored list of findings: reject, warn, hold or ''. */
    public static function worst(?string $json): string
    {
        $found = [];

        foreach (json_decode((string) $json, true) ?: [] as $f) {
            $found[] = $f['severity'] ?? '';
        }

        foreach (['reject', 'warn', 'hold'] as $severity) {
            if (in_array($severity, $found, true)) {
                return $severity;
            }
        }

        return '';
    }
}
