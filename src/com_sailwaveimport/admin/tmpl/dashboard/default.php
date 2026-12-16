<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
?>
<p><?php echo Text::_('COM_SAILWAVEIMPORT_DASHBOARD_INTRO'); ?></p>
<p><a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regattas'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_REGATTAS_TITLE'); ?></a>
<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=import'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_TITLE'); ?></a></p>
