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

/** @var \SailwaveImportManager\Component\SailwaveImport\Site\View\Search\HtmlView $this */
$pages = (int) ceil($this->total / $this::PER_PAGE);
$link  = fn (int $page): string => Route::_('index.php?option=com_sailwaveimport&view=search&q=' . rawurlencode($this->searchQuery) . '&page=' . $page);
?>
<div class="swi sailwave-search">
    <h1><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_TITLE'); ?></h1>
    <?php require __DIR__ . '/_form.php'; ?>

    <?php if (!$this->complete) : ?>
        <p class="swi-muted"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_PREPARING'); ?></p>
    <?php endif; ?>

    <?php if ($this->searchQuery === '') : ?>
    <?php elseif ($this->words === []) : ?>
        <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_TOO_SHORT'); ?></div>
    <?php elseif ($this->rows === []) : ?>
        <div class="swi-empty"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_NONE'); ?></div>
    <?php else : ?>
        <p class="swi-muted"><?php echo Text::sprintf('COM_SAILWAVEIMPORT_SEARCH_FOUND', $this->total); ?></p>
        <ul class="swi-list swi-found">
            <?php foreach ($this->rows as $row) : ?>
                <li>
                    <a class="swi-name" href="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $row->season . '&id=' . (int) $row->id); ?>"><?php echo $this->escape($row->name); ?></a>
                    <span class="swi-muted swi-small"><?php echo $row->regatta_date ? HTMLHelper::_('date', $row->regatta_date, Text::_('DATE_FORMAT_LC3'), 'UTC') : (int) $row->season; ?></span>
                    <?php foreach ($row->lines as $line) : ?>
                        <span class="swi-found__line swi-small"><?php echo $this->escape($line); ?></span>
                    <?php endforeach; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($pages > 1) : ?>
            <nav class="swi-seasons" aria-label="<?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_PAGES'); ?>">
                <?php if ($this->page > 1) : ?>
                    <a class="swi-btn swi-btn--small" href="<?php echo $link($this->page - 1); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_PREVIOUS'); ?></a>
                <?php endif; ?>
                <span class="swi-muted"><?php echo $this->page . ' / ' . $pages; ?></span>
                <?php if ($this->page < $pages) : ?>
                    <a class="swi-btn swi-btn--small" href="<?php echo $link($this->page + 1); ?>"><?php echo Text::_('COM_SAILWAVEIMPORT_SEARCH_NEXT'); ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
