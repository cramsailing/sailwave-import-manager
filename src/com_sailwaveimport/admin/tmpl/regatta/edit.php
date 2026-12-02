<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \SailwaveImportManager\Component\SailwaveImport\Administrator\View\Regatta\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')->useScript('form.validate');
?>
<form action="<?php echo Route::_('index.php?option=com_sailwaveimport&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="regatta-form" class="form-validate" aria-label="<?php echo Text::_('COM_SAILWAVEIMPORT_REGATTA_EDIT', true); ?>">
    <div class="main-card p-3">
        <?php echo $this->form->renderFieldset('details'); ?>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</form>
