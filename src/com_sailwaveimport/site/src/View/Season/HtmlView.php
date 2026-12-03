<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Season;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\ResultsAccess;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadStore;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    public int $season = 0;

    /** @var list<object> */
    public array $regattas = [];

    public function display($tpl = null): void
    {
        $app          = Factory::getApplication();
        $store        = new UploadStore(Factory::getContainer()->get(DatabaseInterface::class));
        $access       = new ResultsAccess($store, ComponentHelper::getParams('com_sailwaveimport'));
        $this->season = $app->getInput()->getInt('season');

        Gate::enforce($app, $access->canView($this->season, $app->getIdentity()));

        $this->regattas = $store->regattasForSeason($this->season);

        if ($this->regattas === []) {
            throw new \RuntimeException(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        Ui::load($this->getDocument());

        parent::display($tpl);
    }
}
