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
use SailwaveImportManager\Component\SailwaveImport\Site\Service\OnSiteGroups;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Post\HtmlView $this */

$races  = static fn (int $n): string => $n === 1 ? Text::_('COM_SAILWAVEIMPORT_UI_RACES_1') : Text::sprintf('COM_SAILWAVEIMPORT_UI_RACES', $n);
$status = static function (string $kind): string {
    if ($kind === 'final') {
        return '<li class="swi-chip swi-chip--ok">' . Text::_('COM_SAILWAVEIMPORT_UI_FINAL') . '</li>';
    }

    return $kind === 'provisional' ? '<li class="swi-chip swi-chip--warn">' . Text::_('COM_SAILWAVEIMPORT_UI_PROVISIONAL') . '</li>' : '';
};
?>
<div class="swi swi-post">
    <div class="swi-head">
        <div>
            <h1><?php echo Text::_('COM_SAILWAVEIMPORT_POST_TITLE'); ?></h1>
            <p class="swi-mode swi-mode--<?php echo $this->autoPost ? 'auto' : 'manual'; ?>" role="status">
                <span class="swi-mode__dot" aria-hidden="true"></span>
                <span class="swi-mode__label"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_MODE_LABEL'); ?>:</span>
                <strong><?php echo Text::_($this->autoPost ? 'COM_SAILWAVEIMPORT_UI_MODE_AUTO' : 'COM_SAILWAVEIMPORT_UI_MODE_MANUAL'); ?></strong>
                <span class="swi-mode__hint">&mdash; <?php echo Text::_($this->autoPost ? 'COM_SAILWAVEIMPORT_UI_MODE_AUTO_HINT' : 'COM_SAILWAVEIMPORT_UI_MODE_MANUAL_HINT'); ?></span>
            </p>
            <p class="swi-muted"><?php echo Text::_($this->autoPost ? 'COM_SAILWAVEIMPORT_POST_INTRO_AUTO' : 'COM_SAILWAVEIMPORT_POST_INTRO'); ?></p>
        </div>
    </div>

    <div class="swi-section">
        <h2><?php echo Text::_('COM_SAILWAVEIMPORT_WAITING'); ?><?php if ($this->waiting) : ?> <span class="swi-count"><?php echo count($this->waiting); ?></span><?php endif; ?></h2>
        <div class="swi-actions">
            <form action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.checknow'); ?>" method="post">
                <?php echo HTMLHelper::_('form.token'); ?>
                <button type="submit" class="swi-btn swi-btn--small swi-btn--fill"><?php echo Text::_('COM_SAILWAVEIMPORT_CHECK_NOW'); ?></button>
            </form>
            <a class="swi-btn swi-btn--small swi-btn--fill" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=upload'); ?>">+ <?php echo Text::_('COM_SAILWAVEIMPORT_UPLOAD_A_FILE'); ?></a>
        </div>
    </div>
    <p class="swi-muted swi-small"><?php echo Text::_('COM_SAILWAVEIMPORT_CHECK_NOW_HINT'); ?></p>
    <?php if ($this->waiting === []) : ?>
        <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_ALL_CLEAR'); ?></div>
    <?php else : ?>
        <?php foreach ($this->waiting as $row) :
            $sum   = Ui::summary($row->summary ?? null);
            $worst = $this->flags[(int) $row->id] ?? '';
            $title = (string) ($sum['event'] ?? '') !== '' ? (string) $sum['event'] : (string) $row->original_name;
            ?>
            <div class="swi-card swi-card--attention">
                <div class="swi-row">
                    <div>
                        <p class="swi-title"><?php echo $this->escape($title); ?></p>
                        <p class="swi-muted swi-small">
                            <?php echo $this->escape($row->original_name); ?> &middot;
                            <?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_UI_SENT_BY', match ($row->source_type) { 'form' => Text::_('COM_SAILWAVEIMPORT_FROM_FORM'), 'import' => Text::_('COM_SAILWAVEIMPORT_FROM_IMPORT'), default => $row->source })); ?> &middot;
                            <?php echo Ui::ago($row->received); ?>
                        </p>
                        <ul class="swi-chips">
                            <?php echo $status((string) ($sum['statusKind'] ?? '')); ?>
                            <?php if (isset($sum['raceCount'])) : ?><li class="swi-chip"><?php echo $races((int) $sum['raceCount']); ?></li><?php endif; ?>
                            <?php if ($row->regatta_name) : ?>
                                <li class="swi-chip swi-chip--info"><?php echo $this->escape($row->regatta_name); ?></li>
                            <?php else : ?>
                                <li class="swi-chip swi-chip--warn"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_CHOOSE_REGATTA'); ?></li>
                            <?php endif; ?>
                            <?php if ($worst === 'reject') : ?>
                                <li class="swi-chip swi-chip--bad"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_CANNOT'); ?></li>
                            <?php elseif ($worst !== '') : ?>
                                <li class="swi-chip swi-chip--warn"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NEEDS_LOOK'); ?></li>
                            <?php elseif ($row->regatta_name) : ?>
                                <li class="swi-chip swi-chip--ok">&#10003; <?php echo Text::_('COM_SAILWAVEIMPORT_UI_LOOKS_GOOD'); ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <a class="swi-btn swi-btn--primary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=review&id=' . (int) $row->id); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_CHECK_AND_PUBLISH'); ?> &rarr;</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2><?php echo Text::_('COM_SAILWAVEIMPORT_LIVE'); ?></h2>
    <p class="swi-muted swi-small"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_ON_SITE_NOTE'); ?></p>
    <?php
    // One regatta row: what is live, its buttons, and its newest earlier versions with the rest behind Show all.
    $regattaList = function (array $rows) use ($status, $races): void { ?>
        <ul class="swi-list">
            <?php foreach ($rows as $r) :
                $sum      = Ui::summary($r->current_summary ?? null);
                $versions = $this->stored[(int) $r->id] ?? [];
                $version  = function (object $v): void { ?>
                    <li>
                        <a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=review&id=' . (int) $v->id); ?>"><?php echo $this->escape($v->original_name); ?></a>
                        <span class="swi-muted swi-small">&middot; <?php echo Text::_($v->state === 'withdrawn' ? 'COM_SAILWAVEIMPORT_UI_TAKEN_DOWN' : 'COM_SAILWAVEIMPORT_UI_REPLACED'); ?> <?php echo Ui::ago($v->decided ?: $v->received); ?></span>
                    </li>
                <?php };
                ?>
                <li>
                    <div>
                        <div class="swi-name"><a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $r->season . '&id=' . (int) $r->id); ?>"><?php echo $this->escape($r->name); ?></a></div>
                        <div class="swi-muted swi-small"><?php echo $this->escape(($r->kind === 'standings' ? Text::_('COM_SAILWAVEIMPORT_KIND_STANDINGS') . ' · ' : '') . HTMLHelper::_('date', $r->regatta_date, Text::_('DATE_FORMAT_LC3'), 'UTC')); ?></div>
                    </div>
                    <div class="swi-actions">
                        <?php if ($r->current_id) : ?>
                            <ul class="swi-chips" style="margin:0;">
                                <?php echo $status((string) ($sum['statusKind'] ?? '')); ?>
                                <?php if (isset($sum['raceCount'])) : ?><li class="swi-chip"><?php echo $races((int) $sum['raceCount']); ?></li><?php endif; ?>
                                <li class="swi-chip swi-chip--ok"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_UI_POSTED_AGO', strip_tags(Ui::ago($r->current_decided))); ?></li>
                            </ul>
                            <a class="swi-btn swi-btn--small swi-btn--quiet" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=review&id=' . (int) $r->current_id); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_TAKE_DOWN'); ?></a>
                        <?php elseif ($r->withdrawn_id) : ?>
                            <span class="swi-chip swi-chip--warn"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_TAKEN_DOWN'); ?></span>
                            <a class="swi-btn swi-btn--small swi-btn--quiet" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=review&id=' . (int) $r->withdrawn_id); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_LOOK_OR_PUT_BACK'); ?></a>
                        <?php else : ?>
                            <span class="swi-chip"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NOTHING_POSTED'); ?></span>
                        <?php endif; ?>
                        <?php if ($r->previous_id) : ?>
                            <form action="<?php echo Route::_('index.php?option=com_sailwaveimport&task=upload.restore'); ?>" method="post">
                                <input type="hidden" name="id" value="<?php echo (int) $r->previous_id; ?>">
                                <?php echo HTMLHelper::_('form.token'); ?>
                                <button type="submit" class="swi-btn swi-btn--small swi-btn--quiet"><?php echo Text::_('COM_SAILWAVEIMPORT_PUT_OLD_BACK'); ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if ($versions !== []) : ?>
                        <details class="swi-versions">
                            <summary class="swi-muted swi-small"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_UI_STORED_VERSIONS', count($versions)); ?></summary>
                            <ul>
                                <?php foreach (array_slice($versions, 0, OnSiteGroups::VERSIONS_SHOWN) as $v) {
                                    $version($v);
                                } ?>
                            </ul>
                            <?php if (count($versions) > OnSiteGroups::VERSIONS_SHOWN) : ?>
                                <details class="swi-versions-more">
                                    <summary class="swi-muted swi-small"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_UI_SHOW_ALL_VERSIONS', count($versions)); ?></summary>
                                    <ul>
                                        <?php foreach (array_slice($versions, OnSiteGroups::VERSIONS_SHOWN) as $v) {
                                            $version($v);
                                        } ?>
                                    </ul>
                                </details>
                            <?php endif; ?>
                        </details>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php };
    $g = $this->groups;
    ?>
    <?php if ($this->regattas === []) : ?>
        <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NO_REGATTAS'); ?></div>
    <?php else : ?>
        <?php if ($g['attention']) : ?>
            <h3 class="swi-group"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_GROUP_ATTENTION'); ?> <span class="swi-count"><?php echo count($g['attention']); ?></span></h3>
            <p class="swi-muted swi-small"><?php echo Text::plural('COM_SAILWAVEIMPORT_UI_GROUP_ATTENTION_HINT', $this->settleDays, $this->settleDays); ?></p>
            <?php $regattaList($g['attention']); ?>
        <?php endif; ?>
        <?php if ($g['recent']) : ?>
            <h3 class="swi-group"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_GROUP_RECENT'); ?></h3>
            <?php $regattaList($g['recent']); ?>
        <?php endif; ?>
        <?php if ($g['next']) : ?>
            <h3 class="swi-group"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_GROUP_NEXT'); ?></h3>
            <?php $regattaList($g['next']); ?>
        <?php endif; ?>
        <?php if ($g['attention'] === [] && $g['recent'] === [] && $g['next'] === []) : ?>
            <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_GROUP_QUIET'); ?></div>
        <?php endif; ?>
        <?php foreach (['earlier' => 'COM_SAILWAVEIMPORT_UI_GROUP_EARLIER', 'later' => 'COM_SAILWAVEIMPORT_UI_GROUP_LATER'] as $key => $label) : ?>
            <?php if ($g[$key]) : ?>
                <details class="swi-fold">
                    <summary><?php echo Text::sprintf($label, count($g[$key])); ?></summary>
                    <?php $regattaList($g[$key]); ?>
                </details>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($this->earlierSeasons) : ?>
        <p class="swi-muted swi-small swi-seasons"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_EARLIER_SEASONS'); ?>
            <?php foreach ($this->earlierSeasons as $i => $year) : ?><?php echo $i ? ' &middot; ' : ' '; ?><a href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=season&season=' . (int) $year); ?>"><?php echo (int) $year; ?></a><?php endforeach; ?>
        </p>
    <?php endif; ?>
</div>
