<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$itemId = Factory::getApplication()->getInput()->getInt('Itemid');
?>
<form class="swi-search" role="search" method="get" action="<?php echo Uri::root(true); ?>/index.php">
    <input type="hidden" name="option" value="com_sailwaveimport">
    <input type="hidden" name="view" value="search">
    <?php if ($itemId > 0) : ?>
        <input type="hidden" name="Itemid" value="<?php echo $itemId; ?>">
    <?php endif; ?>
    <label for="swi-q"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_LABEL'); ?></label>
    <span class="swi-search__row">
        <input type="search" id="swi-q" name="q" class="form-control" minlength="2" maxlength="100" required
               value="<?php echo $this->escape($this->searchQuery ?? ''); ?>">
        <button type="submit" class="swi-btn swi-btn--primary"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_BUTTON'); ?></button>
    </span>
</form>
