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

    /** True when clean FTP files are posted without a person, so the page must not say everything waits. */
    public bool $autoPost = false;

    /** @var array<int,list<object>> Per regatta id, its earlier and taken-down versions. */
    public array $stored = [];

    /** @var array<int,string> Per waiting file, checked now against what is live: reject, warn, hold or ''. */
    public array $flags = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        Gate::requirePost($app);

        $service        = Services::uploads();
        $this->autoPost = (bool) \Joomla\CMS\Component\ComponentHelper::getParams('com_sailwaveimport')->get('auto_post', 0);
        $this->waiting  = $service->waiting();
        $this->regattas = $service->regattas();

        foreach ($this->regattas as $r) {
            if ((int) $r->stored_count > 0) {
                $this->stored[(int) $r->id] = $service->storedVersions((int) $r->id);
            }
        }

        // The same check the review page runs, so a card and its review page never disagree.
        foreach ($this->waiting as $row) {
            $result = $service->checkStored((int) $row->id, $row->regatta_id === null ? null : (int) $row->regatta_id);

            $this->flags[(int) $row->id] = $result === null ? '' : ($result->isRejected() ? 'reject' : ($result->has(\SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding::WARN) ? 'warn' : ($result->isHeld() ? 'hold' : '')));
        }

        Ui::load($this->getDocument());
        $this->getDocument()->setTitle(\Joomla\CMS\Language\Text::_('COM_SAILWAVEIMPORT_POST_TITLE'));

        parent::display($tpl);
    }
}
