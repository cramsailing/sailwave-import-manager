<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Results;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\ResultsAccess;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadStore;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

\defined('_JEXEC') or die;

/** The current season's regattas. Doubles as the menu item the regatta addresses hang from. */
class HtmlView extends BaseHtmlView
{
    public int $season = 0;

    /** @var list<object> */
    public array $regattas = [];

    public int $currentSeason = 0;

    /** @var list<int> Other seasons to offer, newest first. */
    public array $otherSeasons = [];

    /** True when this visitor would have to sign in to see earlier seasons. */
    public bool $earlierLocked = false;

    public bool $canSearch = false;

    public function display($tpl = null): void
    {
        $store        = new UploadStore(Factory::getContainer()->get(DatabaseInterface::class));
        $access       = new ResultsAccess($store, ComponentHelper::getParams('com_sailwaveimport'));
        $this->season = $access->currentSeason();
        $this->regattas = $store->regattasForSeason($this->season);

        $this->currentSeason = $access->currentSeason();
        // The current season and earlier ones; a season still being prepared is not offered.
        $this->otherSeasons = array_values(array_filter(
            array_map('intval', $store->publishedSeasons()),
            fn (int $year): bool => $year <= $this->currentSeason && $year !== $this->season
        ));
        rsort($this->otherSeasons);
        $this->earlierLocked = !$access->canView($this->currentSeason - 1, Factory::getApplication()->getIdentity());

        $this->canSearch = $access->canSearch(Factory::getApplication()->getIdentity());

        Ui::load($this->getDocument());

        parent::display($tpl);
    }
}
