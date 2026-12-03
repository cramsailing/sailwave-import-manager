<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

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
    <h1><?php echo $this->escape($this->regatta->name); ?></h1>
    <?php if (!$this->upload) : ?>
        <p><?php echo Text::_('COM_SAILWAVEIMPORT_POSTED_HERE'); ?></p>
    <?php else : ?>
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
