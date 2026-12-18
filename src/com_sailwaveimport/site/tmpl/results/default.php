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
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Results\HtmlView $this */
$standings = array_values(array_filter($this->regattas, static fn ($r) => $r->kind === 'standings'));
$regattas  = array_values(array_filter($this->regattas, static fn ($r) => $r->kind !== 'standings'));
$posted    = count(array_filter($regattas, static fn ($r) => (bool) $r->has_results));
$address   = static fn (object $r): string => Route::_('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $r->season . '&id=' . (int) $r->id);
?>
<div class="swi sailwave-results">
    <h1><?php echo Text::_('COM_SAILWAVEIMPORT_SEASON_RESULTS'); ?></h1>
    <?php if ($this->canSearch) : ?>
        <?php require __DIR__ . '/../search/_form.php'; ?>
    <?php endif; ?>
    <?php if ($standings !== []) : ?>
        <h2 class="swi-group"><?php echo Text::_('COM_SAILWAVEIMPORT_KIND_STANDINGS'); ?></h2>
        <ul class="swi-list swi-events">
            <?php foreach ($standings as $entry) : ?>
                <li class="<?php echo $entry->has_results ? 'swi-event' : 'swi-event swi-event--pending'; ?>">
                    <a href="<?php echo $address($entry); ?>">
                        <span class="swi-event__main">
                            <span class="swi-name"><?php echo $this->escape($entry->name); ?></span>
                            <span class="swi-muted swi-small"><?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_AS_OF', HTMLHelper::_('date', $entry->regatta_date, Text::_('DATE_FORMAT_LC3'), 'UTC'))); ?></span>
                        </span>
                        <?php if (!$entry->has_results) : ?>
                            <span class="swi-chip"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NOTHING_POSTED'); ?></span>
                        <?php endif; ?>
                        <span class="swi-chevron" aria-hidden="true">&rsaquo;</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($regattas === []) : ?>
        <?php if ($standings === []) : ?>
            <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_NO_REGATTAS'); ?></div>
        <?php endif; ?>
    <?php else : ?>
        <p class="swi-muted"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_POSTED_COUNT', $posted, count($regattas), (int) $this->season); ?></p>
        <ul class="swi-list swi-events">
            <?php foreach ($regattas as $regatta) : ?>
                <?php
                $summary = Ui::summary($regatta->current_summary);
                $status  = $summary['statusKind'] ?? '';
                $boats   = array_sum(array_column($summary['fleets'] ?? [], 'entries'));
                $facts   = [HTMLHelper::_('date', $regatta->regatta_date, Text::_('DATE_FORMAT_LC3'), 'UTC')];

                if (!empty($summary['fleets'])) {
                    $facts[] = Text::plural('COM_SAILWAVEIMPORT_N_FLEETS', count($summary['fleets']));
                }

                if ($boats > 0) {
                    $facts[] = Text::plural('COM_SAILWAVEIMPORT_N_BOATS', $boats);
                }

                if (!empty($summary['raceCount'])) {
                    $facts[] = Text::plural('COM_SAILWAVEIMPORT_N_RACES', (int) $summary['raceCount']);
                }
                ?>
                <li class="<?php echo $regatta->has_results ? 'swi-event' : 'swi-event swi-event--pending'; ?>">
                    <a href="<?php echo $address($regatta); ?>">
                        <span class="swi-date" aria-hidden="true">
                            <span><?php echo HTMLHelper::_('date', $regatta->regatta_date, 'M', 'UTC'); ?></span>
                            <strong><?php echo HTMLHelper::_('date', $regatta->regatta_date, 'j', 'UTC'); ?></strong>
                        </span>
                        <span class="swi-event__main">
                            <span class="swi-name"><?php echo $this->escape($regatta->name); ?></span>
                            <span class="swi-muted swi-small"><?php echo $this->escape(implode(' · ', $facts)); ?></span>
                        </span>
                        <?php if (!$regatta->has_results) : ?>
                            <span class="swi-chip"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_NOTHING_POSTED'); ?></span>
                        <?php elseif ($status === 'final') : ?>
                            <span class="swi-chip swi-chip--ok"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_FINAL'); ?></span>
                        <?php elseif ($status === 'provisional') : ?>
                            <span class="swi-chip swi-chip--warn"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_PROVISIONAL'); ?></span>
                        <?php else : ?>
                            <span class="swi-chip swi-chip--info"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_F_POSTED'); ?></span>
                        <?php endif; ?>
                        <span class="swi-chevron" aria-hidden="true">&rsaquo;</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php
    $past    = array_values(array_filter($this->otherSeasons, fn (int $year): bool => $year < $this->currentSeason));
    $viewing = $this->season !== $this->currentSeason;
    ?>
    <?php if ($past !== [] || $viewing) : ?>
        <nav class="swi-seasons" aria-label="<?php echo Text::_('COM_SAILWAVEIMPORT_PAST_SEASONS'); ?>">
            <?php if ($viewing) : ?>
                <a class="swi-btn swi-btn--small swi-btn--primary" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=results'); ?>"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_CURRENT_SEASON', $this->currentSeason); ?></a>
            <?php endif; ?>
            <?php if ($past !== []) : ?>
                <h2><?php echo Text::_('COM_SAILWAVEIMPORT_PAST_SEASONS'); ?></h2>
                <?php foreach ($past as $year) : ?>
                    <a class="swi-btn swi-btn--small" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=season&season=' . $year); ?>"><?php echo $year; ?></a>
                <?php endforeach; ?>
                <?php if ($this->earlierLocked) : ?>
                    <span class="swi-muted swi-small"><?php echo Text::_('COM_SAILWAVEIMPORT_MEMBERS_ONLY'); ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
