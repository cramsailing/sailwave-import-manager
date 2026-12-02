<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\Notifier;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadService;

\defined('_JEXEC') or die;

/** Builds the upload service with the component's options. */
final class Services
{
    public static function uploads(): UploadService
    {
        return new UploadService(Factory::getContainer()->get(DatabaseInterface::class), ComponentHelper::getParams('com_sailwaveimport'));
    }

    public static function notifier(): Notifier
    {
        return new Notifier(Factory::getContainer()->get(DatabaseInterface::class), ComponentHelper::getParams('com_sailwaveimport'));
    }
}
