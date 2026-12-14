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
use SailwaveImportManager\Component\SailwaveImport\Site\Service\OnSiteGroups;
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

    /** @var array{attention:list<object>, recent:list<object>, next:list<object>, earlier:list<object>, later:list<object>} */
    public array $groups = ['attention' => [], 'recent' => [], 'next' => [], 'earlier' => [], 'later' => []];

    /** Days a final version must stay unchanged before it leaves Needs a look. */
    public int $settleDays = 7;

    /** @var list<int> */
    public array $earlierSeasons = [];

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
        $params         = \Joomla\CMS\Component\ComponentHelper::getParams('com_sailwaveimport');
        $this->settleDays = OnSiteGroups::settleDays($params->get('onsite_settle_days', 7));
        $now              = Factory::getDate();
        $this->groups     = OnSiteGroups::group(
            $this->regattas,
            $now->format('Y-m-d'),
            $now->toUnix(),
            OnSiteGroups::recentDays($params->get('onsite_recent_days', 21)),
            $this->settleDays
        );
        $this->earlierSeasons = $service->earlierSeasons();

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
