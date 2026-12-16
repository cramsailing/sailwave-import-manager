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

/** @var \SailwaveImportManager\Component\SailwaveImport\Administrator\View\Import\HtmlView $this */

$action = Route::_('index.php?option=com_sailwaveimport');
$badge  = ['new' => 'bg-success', 'existing' => 'bg-info', 'skip' => 'bg-secondary', 'error' => 'bg-danger'];
?>
<p><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_INTRO'); ?></p>

<form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" class="card card-body mb-4">
    <div class="mb-3">
        <label for="swi-archive" class="form-label"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_FIELD_FILE'); ?></label>
        <input type="file" class="form-control" id="swi-archive" name="archive" accept=".zip,application/zip" required>
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="swi-accept" name="accept" value="1">
        <label for="swi-accept" class="form-check-label"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_ACCEPT'); ?></label>
    </div>
    <div>
        <button type="submit" class="btn btn-primary" name="task" value="import.check"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_CHECK'); ?></button>
        <button type="submit" class="btn btn-success" name="task" value="import.import"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_GO'); ?></button>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if ($this->report) : ?>
    <?php $c = $this->report['counts']; ?>
    <p><strong><?php echo Text::sprintf('COM_SAILWAVEIMPORT_IMPORT_COUNTS', $c['new'], $c['existing'], $c['skip'], $c['error'], $c['warned']); ?></strong></p>
    <table class="table table-sm">
        <thead>
            <tr>
                <?php foreach (['LINE', 'SEASON', 'NAME', 'DATE', 'FILE', 'RESULT'] as $h) : ?>
                    <th scope="col"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_COL_' . $h); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->report['rows'] as $row) : ?>
                <tr>
                    <td><?php echo (int) $row['line']; ?></td>
                    <td><?php echo (int) $row['season']; ?></td>
                    <td><?php echo $this->escape($row['name']); ?></td>
                    <td><?php echo $this->escape($row['date']); ?></td>
                    <td><?php echo $this->escape($row['file']); ?></td>
                    <td>
                        <span class="badge <?php echo $badge[$row['action']]; ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_ACTION_' . strtoupper($row['action'])); ?></span>
                        <?php if ($row['reason']) : ?>
                            <?php echo $this->escape(Text::sprintf($row['reason'], ...($row['params'] ?? []))); ?>
                        <?php endif; ?>
                        <?php foreach ($row['warnings'] as $w) : ?>
                            <div class="small text-muted"><?php echo $this->escape(Text::sprintf($w['message'], ...$w['params'])); ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($this->batches !== []) : ?>
    <h2><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_BATCHES'); ?></h2>
    <p><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_UNDO_TEXT'); ?></p>
    <?php foreach ($this->batches as $i => $batch) : ?>
        <form action="<?php echo $action; ?>" method="post" class="d-flex flex-wrap gap-3 align-items-center mb-2">
            <span><?php echo Text::sprintf('COM_SAILWAVEIMPORT_IMPORT_BATCH', HTMLHelper::_('date', substr($batch->source, 0, 19), Text::_('DATE_FORMAT_LC2')), (int) $batch->files); ?></span>
            <span class="form-check">
                <input type="checkbox" class="form-check-input" id="swi-confirm-<?php echo (int) $i; ?>" name="confirm" value="1" required>
                <label class="form-check-label" for="swi-confirm-<?php echo (int) $i; ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_UNDO_CONFIRM'); ?></label>
            </span>
            <input type="hidden" name="batch" value="<?php echo $this->escape($batch->source); ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm" name="task" value="import.undo"><?php echo Text::_('COM_SAILWAVEIMPORT_IMPORT_UNDO'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endforeach; ?>
<?php endif; ?>
