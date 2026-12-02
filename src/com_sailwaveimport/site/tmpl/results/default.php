<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Results\HtmlView $this */
?>
<div class="sailwave-results">
    <h1><?php echo Text::sprintf('COM_SAILWAVEIMPORT_SEASON_RESULTS', (int) $this->season); ?></h1>
    <?php if ($this->regattas === []) : ?>
        <p><?php echo Text::_('COM_SAILWAVEIMPORT_NO_REGATTAS'); ?></p>
    <?php else : ?>
        <ul>
            <?php foreach ($this->regattas as $regatta) : ?>
                <li>
                    <a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $regatta->season . '&id=' . (int) $regatta->id); ?>"><?php echo $this->escape($regatta->name); ?></a>
                    <small>(<?php echo $this->escape($regatta->regatta_date); ?>)<?php echo $regatta->has_results ? '' : ' - ' . Text::_('COM_SAILWAVEIMPORT_NOT_POSTED_YET'); ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
