<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Post;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Services;

\defined('_JEXEC') or die;

/** Post Results: waiting files and what is live. */
class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $waiting = [];

    /** @var list<object> */
    public array $regattas = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        Gate::requirePost($app);

        $service        = Services::uploads();
        $this->waiting  = $service->waiting();
        $this->regattas = $service->regattas();

        Ui::load($this->getDocument());
        $this->getDocument()->setTitle(\Joomla\CMS\Language\Text::_('COM_SAILWAVEIMPORT_POST_TITLE'));

        parent::display($tpl);
    }
}
