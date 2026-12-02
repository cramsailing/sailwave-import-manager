<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

final class Gate
{
    /** Guests are sent to log in; people already logged in without the right access are refused. */
    public static function enforce(CMSApplicationInterface $app, bool $allowed): void
    {
        if ($allowed) {
            return;
        }

        if ($app->getIdentity()->guest) {
            $app->enqueueMessage(Text::_('COM_SAILWAVEIMPORT_LOGIN_FOR_EARLIER'), 'notice');
            $app->redirect(Route::_('index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()), false));
        }

        throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
