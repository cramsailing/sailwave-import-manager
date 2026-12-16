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
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Review\HtmlView $this */

$u      = $this->upload;
$p      = $this->result?->parsed;
$sail   = $p && $p->isSailwave;
$canAct = $u->state === 'waiting' && $this->result && !$this->result->isRejected();
$say    = static fn (Finding $f): string => Text::sprintf($f->message, ...$f->params);
$kind   = ['results_v2' => 'Results V2', 'results' => 'Results', 'blog' => 'Results for a blog'];
$asOf   = static fn (string $text): string => trim((string) preg_replace('/^results\s+(?:are|is)\s+(?:final|provisional)\s*(?:as of)?\s*/i', '', $text));
$status = static function (string $k): string {
    if ($k === 'final') {
        return '<span class="swi-chip swi-chip--ok">' . Text::_('COM_SAILWAVEIMPORT_UI_FINAL') . '</span>';
    }

    return $k === 'provisional' ? '<span class="swi-chip swi-chip--warn">' . Text::_('COM_SAILWAVEIMPORT_UI_PROVISIONAL') . '</span>' : '<span class="swi-muted">' . Text::_('COM_SAILWAVEIMPORT_UI_NOT_STATED') . '</span>';
};

// What to tell the person first.
$messages = [];

if ($this->result) {
    foreach ($this->result->findings as $f) {
        if ($f->severity !== Finding::INFO) {
            $messages[] = $this->escape($say($f));
        }
    }
} else {
    foreach (json_decode((string) $u->warnings, true) ?: [] as $f) {
        $messages[] = $this->escape(Text::sprintf($f['message'], ...$f['params']));
    }
}

if ($u->state === 'rejected' && $messages) {
    $verdict = ['bad', '&times;', Text::_('COM_SAILWAVEIMPORT_UI_V_BAD_TITLE'), ''];
} elseif ($u->state !== 'waiting') {
    $verdict = ['info', 'i', Text::_('COM_SAILWAVEIMPORT_UI_V_STATE_TITLE_' . strtoupper($u->state)), Text::sprintf('COM_SAILWAVEIMPORT_STATE_IS', Text::_('COM_SAILWAVEIMPORT_UPLOAD_STATE_' . strtoupper($u->state)))];
} elseif (!$this->result || $this->result->isRejected()) {
    $verdict = ['bad', '&times;', Text::_('COM_SAILWAVEIMPORT_UI_V_BAD_TITLE'), ''];
} elseif ($messages) {
    $verdict = ['warn', '!', Text::_('COM_SAILWAVEIMPORT_UI_V_WARN_TITLE'), ''];
} else {
    $verdict = ['ok', '&#10003;', Text::_('COM_SAILWAVEIMPORT_UI_V_OK_TITLE'), Text::_('COM_SAILWAVEIMPORT_UI_V_OK_TEXT')];
}

$thisRaces = $p ? (int) $p->raceCount : 0;
$live      = $this->current;
?>
<div class="swi swi-review">
    <a class="swi-back" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=post'); ?>">&larr; <?php echo Text::_('COM_SAILWAVEIMPORT_BACK_TO_POST'); ?></a>
    <div class="swi-head">
        <div>
            <h1><?php echo Text::_('COM_SAILWAVEIMPORT_REVIEW_TITLE'); ?></h1>
            <p class="swi-muted"><?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_UI_REVIEW_FILE', $u->original_name)); ?> &middot;
                <?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_UI_SENT_BY', match ($u->source_type) { 'form' => Text::_('COM_SAILWAVEIMPORT_FROM_FORM'), 'import' => Text::_('COM_SAILWAVEIMPORT_FROM_IMPORT'), default => $u->source })); ?> &middot;
                <?php echo Ui::ago($u->received); ?></p>
        </div>
    </div>

    <div class="swi-verdict swi-verdict--<?php echo $verdict[0]; ?>" role="status">
        <span class="swi-icon" aria-hidden="true"><span><?php echo $verdict[1]; ?></span></span>
        <div>
            <h2><?php echo $verdict[2]; ?></h2>
            <?php if ($verdict[3] !== '') : ?><p style="margin:0;"><?php echo $this->escape($verdict[3]); ?></p><?php endif; ?>
            <?php if ($messages && in_array($u->state, ['waiting', 'rejected'], true)) : ?>
                <ul><?php foreach ($messages as $m) : ?><li><?php echo $m; ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($sail) : ?>
        <div class="swi-compare">
            <section class="swi-card">
                <h2><?php echo Text::_('COM_SAILWAVEIMPORT_UI_THIS_FILE'); ?></h2>
                <dl class="swi-facts">
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_EVENT'); ?></dt><dd><?php echo $p->event !== '' ? $this->escape($p->event . ($p->venue !== '' ? ' - ' . $p->venue : '')) : '<span class="swi-muted">' . Text::_('COM_SAILWAVEIMPORT_UI_NOT_STATED') . '</span>'; ?></dd></div>
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_STATUS'); ?></dt><dd><?php echo $status($p->statusKind); ?></dd></div>
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_ASOF'); ?></dt><dd><?php echo $this->escape($asOf($p->statusText)); ?></dd></div>
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_RACES'); ?></dt><dd><?php echo $thisRaces; ?>
                        <?php if ($live && $live->raceCount !== null && $thisRaces !== (int) $live->raceCount) : ?>
                            <span class="swi-chip swi-delta <?php echo $thisRaces > (int) $live->raceCount ? 'swi-chip--ok' : 'swi-chip--bad'; ?>"><?php echo $thisRaces > (int) $live->raceCount ? '+' . ($thisRaces - (int) $live->raceCount) : '&minus;' . ((int) $live->raceCount - $thisRaces); ?></span>
                        <?php endif; ?></dd></div>
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_FLEETS'); ?></dt><dd><?php echo $this->escape(implode(', ', array_map(static fn ($f) => $f['name'], $p->fleets))); ?></dd></div>
                    <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_TEMPLATE'); ?></dt><dd><?php echo $this->escape($kind[$p->templateKind] ?? $p->templateKind); ?></dd></div>
                </dl>
            </section>
            <section class="swi-card">
                <h2><?php echo Text::_('COM_SAILWAVEIMPORT_UI_ON_SITE_NOW'); ?></h2>
                <?php if ($live) : ?>
                    <dl class="swi-facts">
                        <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_STATUS'); ?></dt><dd><?php echo $status((string) $live->status); ?></dd></div>
                        <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_ASOF'); ?></dt><dd><?php echo $this->escape($asOf((string) $live->statusText)); ?></dd></div>
                        <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_RACES'); ?></dt><dd><?php echo $live->raceCount !== null ? (int) $live->raceCount : '&ndash;'; ?></dd></div>
                        <div><dt><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_POSTED'); ?></dt><dd><?php echo Ui::ago($live->received); ?></dd></div>
                    </dl>
                <?php else : ?>
                    <p class="swi-muted" style="margin:0;"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NOTHING_POSTED'); ?></p>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>

    <?php if ($canAct) : ?>
        <form class="swi-panel" action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.publish'); ?>" method="post">
            <input type="hidden" name="id" value="<?php echo (int) $u->id; ?>">
            <div class="swi-field">
                <label for="sw-regatta"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_WHICH_REGATTA'); ?></label>
                <select id="sw-regatta" name="regatta_id">
                    <option value="0"><?php echo Text::_('COM_SAILWAVEIMPORT_CHOOSE_REGATTA'); ?></option>
                    <?php foreach ($this->regattas as $season => $rows) : ?>
                        <optgroup label="<?php echo (int) $season; ?>">
                            <?php foreach ($rows as $r) : ?>
                                <option value="<?php echo (int) $r->id; ?>"<?php echo (int) $r->id === $this->regattaId ? ' selected' : ''; ?>><?php echo $this->escape($r->name . ' (' . $r->regatta_date . ')'); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($this->result->has(Finding::WARN)) : ?>
                <label class="swi-check" for="sw-ack">
                    <input type="checkbox" id="sw-ack" name="acknowledge" value="1">
                    <span><?php echo Text::_('COM_SAILWAVEIMPORT_UI_ACK'); ?></span>
                </label>
            <?php endif; ?>
            <?php echo HTMLHelper::_('form.token'); ?>
            <div class="swi-buttons">
                <button type="submit" class="swi-btn swi-btn--primary swi-btn--big"><?php echo Text::_('COM_SAILWAVEIMPORT_PUBLISH'); ?></button>
                <button type="submit" class="swi-btn" formaction="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.assign'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_RECHECK'); ?></button>
                <span class="swi-spacer"></span>
                <button type="submit" class="swi-btn swi-btn--danger" formaction="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.discard'); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_DISCARD'); ?></button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($u->state === 'current') : ?>
        <form class="swi-panel" action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.takedown'); ?>" method="post">
            <input type="hidden" name="id" value="<?php echo (int) $u->id; ?>">
            <h2><?php echo Text::_('COM_SAILWAVEIMPORT_UI_TAKE_DOWN_TITLE'); ?></h2>
            <p class="swi-muted"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_TAKE_DOWN_TEXT'); ?></p>
            <label class="swi-check" for="sw-confirm-down">
                <input type="checkbox" id="sw-confirm-down" name="confirm" value="1" required>
                <span><?php echo Text::_('COM_SAILWAVEIMPORT_UI_TAKE_DOWN_CONFIRM'); ?></span>
            </label>
            <?php echo HTMLHelper::_('form.token'); ?>
            <div class="swi-buttons">
                <button type="submit" class="swi-btn swi-btn--danger-outline"><?php echo Text::_('COM_SAILWAVEIMPORT_TAKE_DOWN'); ?></button>
            </div>
        </form>
    <?php elseif (in_array($u->state, ['replaced', 'withdrawn'], true)) : ?>
        <form class="swi-panel" action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.restore'); ?>" method="post">
            <input type="hidden" name="id" value="<?php echo (int) $u->id; ?>">
            <p class="swi-muted"><?php echo Text::_($u->state === 'withdrawn' ? 'COM_SAILWAVEIMPORT_UI_PUT_BACK_WITHDRAWN_TEXT' : 'COM_SAILWAVEIMPORT_UI_PUT_BACK_REPLACED_TEXT'); ?></p>
            <?php echo HTMLHelper::_('form.token'); ?>
            <div class="swi-buttons">
                <button type="submit" class="swi-btn swi-btn--primary"><?php echo Text::_('COM_SAILWAVEIMPORT_PUT_BACK'); ?></button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($this->canManage && $u->state !== 'current') : ?>
        <form class="swi-panel" action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.delete'); ?>" method="post">
            <input type="hidden" name="id" value="<?php echo (int) $u->id; ?>">
            <h2><?php echo Text::_('COM_SAILWAVEIMPORT_UI_DELETE_TITLE'); ?></h2>
            <p class="swi-muted"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_DELETE_TEXT'); ?></p>
            <label class="swi-check" for="sw-confirm-delete">
                <input type="checkbox" id="sw-confirm-delete" name="confirm" value="1" required>
                <span><?php echo Text::_('COM_SAILWAVEIMPORT_UI_DELETE_CONFIRM'); ?></span>
            </label>
            <?php echo HTMLHelper::_('form.token'); ?>
            <div class="swi-buttons">
                <button type="submit" class="swi-btn swi-btn--danger-outline"><?php echo Text::_('COM_SAILWAVEIMPORT_DELETE'); ?></button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($this->previewUrl !== '') : ?>
        <h2><?php echo Text::_('COM_SAILWAVEIMPORT_PREVIEW'); ?></h2>
        <p class="swi-muted swi-small swi-preview-note"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_PREVIEW_NOTE'); ?></p>
        <div class="sailwave-frame-scroller" style="overflow-x:auto;">
            <iframe class="sailwave-frame" data-sailwave-frame data-pan="0" src="<?php echo $this->escape($this->previewUrl); ?>" sandbox="allow-scripts" scrolling="no"
                    title="<?php echo $this->escape(Text::_('COM_SAILWAVEIMPORT_PREVIEW')); ?>" style="width:100%;height:600px;border:0;display:block;"></iframe>
        </div>
    <?php endif; ?>
</div>
