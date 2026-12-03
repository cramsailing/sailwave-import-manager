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

    public function display($tpl = null): void
    {
        $store        = new UploadStore(Factory::getContainer()->get(DatabaseInterface::class));
        $access       = new ResultsAccess($store, ComponentHelper::getParams('com_sailwaveimport'));
        $this->season = $access->currentSeason();
        $this->regattas = $store->regattasForSeason($this->season);

        Ui::load($this->getDocument());

        parent::display($tpl);
    }
}
