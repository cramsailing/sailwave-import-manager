<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Upload\HtmlView $this */
?>
<div class="sailwave-upload">
    <h1><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_TITLE'); ?></h1>
    <p><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_INTRO'); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.save'); ?>" method="post" enctype="multipart/form-data" class="form-validate">
        <div class="mb-3">
            <label class="form-label" for="sw-regatta"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_REGATTA'); ?></label>
            <select class="form-select" id="sw-regatta" name="regatta_id">
                <option value="0"><?php echo Text::_('COM_SAILWAVEIMPORT_DETECT_FROM_FILE'); ?></option>
                <?php foreach ($this->regattas as $r) : ?>
                    <option value="<?php echo (int) $r->id; ?>"><?php echo $this->escape($r->name . ' (' . $r->regatta_date . ')'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="sw-file"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_FILE'); ?></label>
            <input class="form-control" type="file" id="sw-file" name="file" accept=".htm,.html,text/html" required>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_BUTTON'); ?></button>
        <a class="btn btn-link" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=post'); ?>"><?php echo Text::_('JCANCEL'); ?></a>
    </form>
</div>
