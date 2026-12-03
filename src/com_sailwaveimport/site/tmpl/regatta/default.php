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
<div class="sailwave-regatta">
    <h1><?php echo $this->escape($this->regatta->name); ?></h1>
    <?php if (!$this->upload) : ?>
        <p><?php echo Text::_('COM_SAILWAVEIMPORT_POSTED_HERE'); ?></p>
    <?php else : ?>
        <div class="sailwave-frame-scroller" style="overflow-x:auto;">
            <iframe class="sailwave-frame"
                    data-sailwave-frame
                    src="<?php echo $this->escape($this->frameUrl); ?>"
                    sandbox="allow-scripts"
                    scrolling="no"
                    title="<?php echo $this->escape(Text::sprintf('COM_SAILWAVEIMPORT_FRAME_TITLE', $this->regatta->name)); ?>"
                    style="width:100%;height:600px;border:0;display:block;"></iframe>
        </div>
        <noscript><p><a href="<?php echo $this->escape($this->frameUrl); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_OPEN_RESULTS'); ?></a></p></noscript>
    <?php endif; ?>
</div>
