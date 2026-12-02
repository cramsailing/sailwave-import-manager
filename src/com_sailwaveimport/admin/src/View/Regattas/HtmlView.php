<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\View\Regattas;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    public $filterForm;

    public $activeFilters = [];

    protected $items = [];

    protected $pagination;

    protected $state;

    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar();

        $this->filterForm
            ->addControlField('task')
            ->addControlField('boxchecked', '0');

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $user      = $this->getCurrentUser();
        $canManage = $user->authorise('sailwaveimport.manage', 'com_sailwaveimport');
        $toolbar   = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_SAILWAVEIMPORT_REGATTAS_TITLE'), 'calendar');

        if ($canManage) {
            $toolbar->addNew('regatta.add');

            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true);
            $child = $dropdown->getChildToolbar();
            $child->publish('regattas.publish')->listCheck(true);
            $child->unpublish('regattas.unpublish')->listCheck(true);
            $child->trash('regattas.trash')->listCheck(true);

            if ($this->state->get('filter.published') == -2) {
                $toolbar->delete('regattas.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                    ->message('JGLOBAL_CONFIRM_DELETE')
                    ->listCheck(true);
            }
        }

        if ($user->authorise('core.admin', 'com_sailwaveimport') || $user->authorise('core.options', 'com_sailwaveimport')) {
            $toolbar->preferences('com_sailwaveimport');
        }
    }
}
