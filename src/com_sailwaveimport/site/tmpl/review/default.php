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
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Review\HtmlView $this */

$u      = $this->upload;
$p      = $this->result?->parsed;
$canAct = $u->state === 'waiting' && $this->result && !$this->result->isRejected();
$say    = static fn (Finding $f): string => Text::sprintf($f->message, ...$f->params);
$class  = [Finding::REJECT => 'danger', Finding::HOLD => 'warning', Finding::WARN => 'warning', Finding::INFO => 'info'];
$kind   = ['results_v2' => 'Results V2', 'results' => 'Results', 'blog' => 'Results for a blog'];
?>
<div class="sailwave-review">
    <h1><?php echo Text::_('COM_SAILWAVEIMPORT_REVIEW_TITLE'); ?></h1>
    <p><a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=post'); ?>">&larr; <?php echo Text::_('COM_SAILWAVEIMPORT_BACK_TO_POST'); ?></a></p>

    <?php if ($u->state !== 'waiting') : ?>
        <div class="alert alert-info"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_STATE_IS', Text::_('COM_SAILWAVEIMPORT_UPLOAD_STATE_' . strtoupper($u->state))); ?></div>
    <?php endif; ?>

    <?php if ($this->result) : ?>
        <?php foreach ($this->result->findings as $f) : ?>
            <div class="alert alert-<?php echo $class[$f->severity]; ?>"><?php echo $this->escape($say($f)); ?></div>
        <?php endforeach; ?>
    <?php else : ?>
        <?php foreach (json_decode((string) $u->warnings, true) ?: [] as $f) : ?>
            <div class="alert alert-danger"><?php echo $this->escape(Text::sprintf($f['message'], ...$f['params'])); ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($p && $p->isSailwave) : ?>
        <h2><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY'); ?></h2>
        <dl class="row">
            <dt class="col-sm-3"><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY_EVENT'); ?></dt>
            <dd class="col-sm-9"><?php echo $p->event !== '' ? $this->escape($p->event . ($p->venue !== '' ? ' - ' . $p->venue : '')) : '<em>' . Text::_('COM_SAILWAVEIMPORT_SUMMARY_NO_EVENT') . '</em>'; ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY_STATUS'); ?></dt>
            <dd class="col-sm-9"><strong><?php echo $p->statusKind === 'provisional' ? Text::_('COM_SAILWAVEIMPORT_PROVISIONAL') : ($p->statusKind === 'final' ? Text::_('COM_SAILWAVEIMPORT_FINAL') : Text::_('COM_SAILWAVEIMPORT_STATUS_UNKNOWN')); ?></strong> <?php echo $this->escape($p->statusText); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY_FLEETS'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape(implode(', ', array_map(static fn ($f) => $f['name'] . ($f['sailed'] !== null ? ' (' . $f['sailed'] . ')' : ''), $p->fleets))); ?> &mdash; <?php echo Text::sprintf('COM_SAILWAVEIMPORT_SUMMARY_RACES', (int) $p->raceCount); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY_TEMPLATE'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape($kind[$p->templateKind] ?? $p->templateKind); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_SAILWAVEIMPORT_SUMMARY_REPLACES'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->current
                ? $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_SUMMARY_REPLACES_CURRENT', HTMLHelper::_('date', $this->current->received, Text::_('DATE_FORMAT_LC5')), (int) $this->current->raceCount))
                : Text::_('COM_SAILWAVEIMPORT_SUMMARY_REPLACES_NOTHING'); ?></dd>
        </dl>
    <?php endif; ?>

    <?php if ($canAct) : ?>
        <form action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.publish'); ?>" method="post" class="mb-4">
            <input type="hidden" name="id" value="<?php echo (int) $u->id; ?>">
            <div class="mb-3">
                <label class="form-label" for="sw-regatta"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_REGATTA'); ?></label>
                <select class="form-select" id="sw-regatta" name="regatta_id">
                    <option value="0"><?php echo Text::_('COM_SAILWAVEIMPORT_CHOOSE_REGATTA'); ?></option>
                    <?php foreach ($this->regattas as $r) : ?>
                        <option value="<?php echo (int) $r->id; ?>"<?php echo (int) $r->id === $this->regattaId ? ' selected' : ''; ?>><?php echo $this->escape($r->name . ' (' . $r->regatta_date . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($this->result->has(Finding::WARN)) : ?>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="sw-ack" name="acknowledge" value="1">
                    <label class="form-check-label" for="sw-ack"><?php echo Text::_('COM_SAILWAVEIMPORT_ACKNOWLEDGE'); ?></label>
                </div>
            <?php endif; ?>
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-success"><?php echo Text::_('COM_SAILWAVEIMPORT_PUBLISH'); ?></button>
            <button type="submit" class="btn btn-outline-secondary" formaction="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.assign'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_RECHECK'); ?></button>
            <button type="submit" class="btn btn-outline-danger" formaction="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.discard'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_DISCARD'); ?></button>
        </form>
    <?php endif; ?>

    <?php if ($this->previewUrl !== '') : ?>
        <h2><?php echo Text::_('COM_SAILWAVEIMPORT_PREVIEW'); ?></h2>
        <div class="sailwave-frame-scroller" style="overflow-x:auto;">
            <iframe class="sailwave-frame" data-sailwave-frame src="<?php echo $this->escape($this->previewUrl); ?>" sandbox="allow-scripts"
                    title="<?php echo $this->escape(Text::_('COM_SAILWAVEIMPORT_PREVIEW')); ?>" style="width:100%;height:600px;border:0;display:block;"></iframe>
        </div>
    <?php endif; ?>
</div>
