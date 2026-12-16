<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Search;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\ResultsAccess;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\SearchStore;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\SearchTerms;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadStore;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

\defined('_JEXEC') or die;

/** Signed-in members search regatta names and posted results. */
class HtmlView extends BaseHtmlView
{
    public const PER_PAGE = 20;

    public string $searchQuery = '';

    /** @var list<string> Empty when the query is too short to search for. */
    public array $words = [];

    /** @var list<object> */
    public array $rows = [];

    public int $total = 0;

    public int $page = 1;

    /** False while older files are still being prepared for searching. */
    public bool $complete = true;

    public function display($tpl = null): void
    {
        $app    = Factory::getApplication();
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $access = new ResultsAccess(new UploadStore($db), ComponentHelper::getParams('com_sailwaveimport'));
        $user   = $app->getIdentity();

        Gate::enforce($app, $access->canSearch($user), 'COM_SAILWAVEIMPORT_LOGIN_TO_SEARCH');

        $this->searchQuery = trim($app->getInput()->getString('q', ''));
        $this->words       = SearchTerms::words($this->searchQuery);
        $this->page        = max(1, min(1000, $app->getInput()->getInt('page', 1)));

        if ($this->words !== []) {
            $store          = new SearchStore($db);
            $this->complete = $store->index();
            $found          = $store->search($this->words, $access->viewableSeasons($user), ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
            $this->rows     = $found['rows'];
            $this->total    = $found['total'];
        }

        Ui::load($this->getDocument());

        parent::display($tpl);
    }
}
