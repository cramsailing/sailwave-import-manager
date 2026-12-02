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

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Post\HtmlView $this */
?>
<div class="sailwave-post">
    <h1><?php echo Text::_('COM_SAILWAVEIMPORT_POST_TITLE'); ?></h1>
    <p><?php echo Text::_('COM_SAILWAVEIMPORT_POST_INTRO'); ?></p>
    <p><a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=upload'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_A_FILE'); ?></a></p>

    <h2><?php echo Text::_('COM_SAILWAVEIMPORT_WAITING'); ?></h2>
    <?php if ($this->waiting === []) : ?>
        <p><?php echo Text::_('COM_SAILWAVEIMPORT_NOTHING_WAITING'); ?></p>
    <?php else : ?>
        <table class="table">
            <thead><tr>
                <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_RECEIVED'); ?></th>
                <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_FROM'); ?></th>
                <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_REGATTA'); ?></th>
                <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_FILE'); ?></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($this->waiting as $row) : ?>
                <tr>
                    <td><?php echo HTMLHelper::_('date', $row->received, Text::_('DATE_FORMAT_LC5')); ?></td>
                    <td><?php echo $this->escape($row->source_type === 'form' ? Text::_('COM_SAILWAVEIMPORT_FROM_FORM') : $row->source); ?></td>
                    <td><?php echo $row->regatta_name ? $this->escape($row->regatta_name) : '<em>' . Text::_('COM_SAILWAVEIMPORT_NOT_ASSIGNED') . '</em>'; ?></td>
                    <td><?php echo $this->escape($row->original_name); ?></td>
                    <td><a class="btn btn-sm btn-secondary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=review&id=' . (int) $row->id); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_CHECK_AND_PUBLISH'); ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2><?php echo Text::_('COM_SAILWAVEIMPORT_LIVE'); ?></h2>
    <table class="table">
        <thead><tr>
            <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_REGATTA'); ?></th>
            <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_DATE'); ?></th>
            <th><?php echo Text::_('COM_SAILWAVEIMPORT_COL_STATE'); ?></th>
            <th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($this->regattas as $r) : ?>
            <tr>
                <td><a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $r->season . '&id=' . (int) $r->id); ?>"><?php echo $this->escape($r->name); ?></a></td>
                <td><?php echo $this->escape($r->regatta_date); ?></td>
                <td><?php echo $r->current_id ? Text::_('COM_SAILWAVEIMPORT_STATE_LIVE') : Text::_('COM_SAILWAVEIMPORT_STATE_NONE'); ?></td>
                <td>
                    <?php if ($r->previous_id) : ?>
                        <form action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.restore'); ?>" method="post" class="d-inline">
                            <input type="hidden" name="id" value="<?php echo (int) $r->previous_id; ?>">
                            <?php echo HTMLHelper::_('form.token'); ?>
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><?php echo Text::_('COM_SAILWAVEIMPORT_PUT_OLD_BACK'); ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
