<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Builds a pickup wired to the site's database and the component's options. */
final class PickupFactory
{
    public static function create(): Pickup
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $params = ComponentHelper::getParams('com_sailwaveimport');

        return new Pickup(new UploadService($db, $params), new Notifier($db, $params), $params);
    }
}
