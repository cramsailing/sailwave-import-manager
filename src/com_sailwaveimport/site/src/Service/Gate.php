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
    public const POST = 'sailwaveimport.post';

    /** Only people with the posting permission may use the screens that publish. */
    public static function requirePost(CMSApplicationInterface $app): void
    {
        self::enforce($app, $app->getIdentity()->authorise(self::POST, 'com_sailwaveimport'), 'COM_SAILWAVEIMPORT_LOGIN_TO_POST');
    }

    public static function canManage(CMSApplicationInterface $app): bool
    {
        return $app->getIdentity()->authorise('sailwaveimport.manage', 'com_sailwaveimport');
    }

    /** Guests are sent to log in; people already logged in without the right access are refused. */
    public static function enforce(CMSApplicationInterface $app, bool $allowed, string $loginMessage = 'COM_SAILWAVEIMPORT_LOGIN_FOR_EARLIER'): void
    {
        if ($allowed) {
            return;
        }

        if ($app->getIdentity()->guest) {
            $app->enqueueMessage(Text::_($loginMessage), 'notice');
            $app->redirect(Route::_('index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()), false));
        }

        throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}
