<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Upload;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Services;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    /** @var array<int,list<object>> Regattas to choose from, keyed by season. */
    public array $regattas = [];

    public function display($tpl = null): void
    {
        Gate::requirePost(Factory::getApplication());

        $this->regattas = Services::uploads()->choices();

        Ui::load($this->getDocument());
        $this->getDocument()->setTitle(\Joomla\CMS\Language\Text::_('COM_SAILWAVEIMPORT_UPLOAD_TITLE'));

        parent::display($tpl);
    }
}
