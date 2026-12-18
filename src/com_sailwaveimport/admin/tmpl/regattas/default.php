<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \SailwaveImportManager\Component\SailwaveImport\Administrator\View\Regattas\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('table.columns')->useScript('multiselect');

$user      = $this->getCurrentUser();
$canManage = $user->authorise('sailwaveimport.manage', 'com_sailwaveimport');
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_sailwaveimport&view=regattas'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container" class="j-main-container">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span>
                <?php echo Text::_('COM_SAILWAVEIMPORT_REGATTAS_EMPTY'); ?>
            </div>
        <?php else : ?>
            <table class="table">
                <caption class="visually-hidden"><?php echo Text::_('COM_SAILWAVEIMPORT_REGATTAS_TITLE'); ?></caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col" class="w-1 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SAILWAVEIMPORT_FIELD_NAME', 'a.name', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_KIND'); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SAILWAVEIMPORT_FIELD_SEASON', 'a.season', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SAILWAVEIMPORT_FIELD_DATE', 'a.regatta_date', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_ALIAS'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_SAILWAVEIMPORT_FIELD_MATCH'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_SAILWAVEIMPORT_HEADING_UPLOADS'); ?></th>
                        <th scope="col" class="w-3"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->items as $i => $item) : ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->name); ?></td>
                            <td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->published, $i, 'regattas.', $canManage); ?></td>
                            <th scope="row">
                                <?php if ($canManage) : ?>
                                    <a href="<?php echo Route::_('index.php?option=com_sailwaveimport&task=regatta.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->name); ?></a>
                                <?php else : ?>
                                    <?php echo $this->escape($item->name); ?>
                                <?php endif; ?>
                            </th>
                            <td><?php echo Text::_($item->kind === 'standings' ? 'COM_SAILWAVEIMPORT_KIND_STANDINGS' : 'COM_SAILWAVEIMPORT_KIND_REGATTA'); ?></td>
                            <td><?php echo (int) $item->season; ?></td>
                            <td><?php echo $this->escape($item->regatta_date); ?></td>
                            <td><code>/<?php echo (int) $item->season; ?>/<?php echo $this->escape($item->alias); ?></code></td>
                            <td><?php echo $this->escape($item->match_text); ?></td>
                            <td><?php echo (int) $item->upload_count; ?></td>
                            <td><?php echo (int) $item->id; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>
        <?php echo $this->filterForm->renderControlFields(); ?>
    </div>
</form>
