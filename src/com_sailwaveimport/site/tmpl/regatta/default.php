<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Regatta\HtmlView $this */
?>
<?php if ($this->upload && $this->fullWidthBelow > 0) : ?>
<style>
@media (max-width: <?php echo (int) $this->fullWidthBelow; ?>px) {
    .sailwave-regatta { box-sizing: border-box; width: 100vw; max-width: 100vw; margin-left: calc(50% - 50vw); padding-left: 2.5vw; padding-right: 2.5vw; }
}
</style>
<?php endif; ?>
<div class="sailwave-regatta">
    <?php $status = Ui::summary($this->upload->summary ?? null)['statusKind'] ?? ''; ?>
    <div class="swi swi--wide">
        <a class="swi-back" href="<?php echo $this->escape($this->listUrl); ?>">&lsaquo; <?php echo Text::sprintf('COM_SAILWAVEIMPORT_ALL_RESULTS', (int) $this->regatta->season); ?></a>
        <div class="swi-head swi-banner">
            <div>
                <h1><?php echo $this->escape($this->regatta->name); ?></h1>
                <p class="swi-meta">
                    <?php $date = HTMLHelper::_('date', $this->regatta->regatta_date, Text::_('DATE_FORMAT_LC3'), 'UTC'); ?>
                    <span><?php echo $this->escape($this->regatta->kind === 'standings' ? Text::sprintf('COM_SAILWAVEIMPORT_AS_OF', $date) : $date); ?></span>
                    <?php if ($status === 'final') : ?>
                        <span class="swi-chip swi-chip--ok"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_FINAL'); ?></span>
                    <?php elseif ($status === 'provisional') : ?>
                        <span class="swi-chip swi-chip--warn"><?php echo Text::_('COM_SAILWAVEIMPORT_UI_PROVISIONAL'); ?></span>
                    <?php endif; ?>
                    <?php if ($this->upload) : ?>
                        <span class="swi-muted"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_UI_POSTED_AGO', Ui::ago($this->upload->decided ?: $this->upload->received)); ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($this->upload) : ?>
                <a class="swi-btn swi-btn--small swi-btn--primary" href="<?php echo $this->escape($this->frameUrl); ?>" target="_blank" rel="noopener"><?php echo Text::_('COM_SAILWAVEIMPORT_FULL_PAGE'); ?></a>
            <?php endif; ?>
        </div>
        <?php if (!$this->upload) : ?>
            <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_POSTED_HERE'); ?></div>
        <?php endif; ?>
    </div>
    <?php if ($this->upload) : ?>
        <div class="sailwave-frame-scroller" style="overflow-x:auto;">
            <iframe class="sailwave-frame"
                    data-sailwave-frame
                    data-pan="<?php echo $this->freezeColumns ? '1' : '0'; ?>"
                    src="<?php echo $this->escape($this->frameUrl); ?>"
                    sandbox="allow-scripts"
                    scrolling="no"
                    title="<?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_FRAME_TITLE', $this->regatta->name)); ?>"
                    style="width:100%;height:600px;border:0;display:block;"></iframe>
        </div>
        <noscript><p><a href="<?php echo $this->escape($this->frameUrl); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_OPEN_RESULTS'); ?></a></p></noscript>
    <?php endif; ?>
</div>
