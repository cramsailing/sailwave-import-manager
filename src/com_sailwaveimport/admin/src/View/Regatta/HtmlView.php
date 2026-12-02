<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\View\Regatta;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected $form;

    protected $item;

    public function display($tpl = null): void
    {
        $model      = $this->getModel();
        $this->form = $model->getForm();
        $this->item = $model->getItem();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew = (int) $this->item->id === 0;

        ToolbarHelper::title(Text::_($isNew ? 'COM_SAILWAVEIMPORT_REGATTA_NEW' : 'COM_SAILWAVEIMPORT_REGATTA_EDIT'), 'calendar');
        ToolbarHelper::apply('regatta.apply');
        ToolbarHelper::save('regatta.save');
        ToolbarHelper::cancel('regatta.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
