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
<div class="swi swi-upload">
    <a class="swi-back" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=post'); ?>">&larr; <?php echo Text::_('COM_SAILWAVEIMPORT_BACK_TO_POST'); ?></a>
    <div class="swi-head">
        <div>
            <h1><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_TITLE'); ?></h1>
            <p class="swi-muted"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_UPLOAD_LEAD'); ?></p>
        </div>
    </div>

    <ol class="swi-steps">
        <li><?php echo Text::_('COM_SAILWAVEIMPORT_UI_STEP_1'); ?></li>
        <li><?php echo Text::_('COM_SAILWAVEIMPORT_UI_STEP_2'); ?></li>
        <li><?php echo Text::_('COM_SAILWAVEIMPORT_UI_STEP_3'); ?></li>
    </ol>

    <form class="swi-panel" action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.save'); ?>" method="post" enctype="multipart/form-data">
        <div class="swi-field">
            <label for="sw-file"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_FILE'); ?></label>
            <input type="file" id="sw-file" name="file" accept=".htm,.html,text/html" required>
        </div>
        <div class="swi-field">
            <label for="sw-regatta"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_REGATTA'); ?></label>
            <select id="sw-regatta" name="regatta_id">
                <option value="0"><?php echo Text::_('COM_SAILWAVEIMPORT_DETECT_FROM_FILE'); ?></option>
                <?php foreach ($this->regattas as $season => $rows) : ?>
                    <optgroup label="<?php echo (int) $season; ?>">
                        <?php foreach ($rows as $r) : ?>
                            <option value="<?php echo (int) $r->id; ?>"><?php echo $this->escape($r->name . ' (' . $r->regatta_date . ')'); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
        <div class="swi-buttons">
            <button type="submit" class="swi-btn swi-btn--primary swi-btn--big"><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_BUTTON'); ?></button>
            <a class="swi-btn swi-btn--quiet" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=post'); ?>"><?php echo Text::_('JCANCEL'); ?></a>
        </div>
    </form>
</div>
