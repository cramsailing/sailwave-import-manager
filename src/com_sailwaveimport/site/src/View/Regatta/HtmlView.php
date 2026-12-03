<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Regatta;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\ResultsAccess;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadStore;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;

\defined('_JEXEC') or die;

/** A regatta's fixed address: a normal page with the stored results in a sandboxed frame. */
class HtmlView extends BaseHtmlView
{
    public object $regatta;

    public ?object $upload = null;

    public string $frameUrl = '';

    /** Address of the list this regatta belongs to. */
    public string $listUrl = '';

    /** Screen width in pixels below which the results fill the screen; 0 for never. */
    public int $fullWidthBelow = 0;

    /** Keep the rank and skipper in view while the table scrolls sideways. */
    public bool $freezeColumns = true;

    public function display($tpl = null): void
    {
        $app   = Factory::getApplication();
        $store = new UploadStore(Factory::getContainer()->get(DatabaseInterface::class));

        $regatta = $store->regatta($app->getInput()->getInt('id'));

        if (!$regatta) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $access = new ResultsAccess($store, ComponentHelper::getParams('com_sailwaveimport'));
        Gate::enforce($app, $access->canView((int) $regatta->season, $app->getIdentity()));

        $this->regatta        = $regatta;
        $this->freezeColumns  = (bool) ComponentHelper::getParams('com_sailwaveimport')->get('freeze_columns', 1);
        $this->fullWidthBelow = max(0, (int) ComponentHelper::getParams('com_sailwaveimport')->get('full_width_below', 1200));
        $this->upload  = $store->findCurrent((int) $regatta->id);

        if ($this->upload) {
            // The checksum in the address makes a new version load fresh instead of from the browser cache.
            $this->frameUrl = Route::_(
                'index.php?option=com_sailwaveimport&task=file.serve&id=' . (int) $regatta->id
                . '&v=' . substr($this->upload->sha256, 0, 12),
                false
            );

            $this->getDocument()->getWebAssetManager()->useScript('com_sailwaveimport.frame');
        }

        $this->listUrl = Route::_(
            'index.php?option=com_sailwaveimport&view=' . ((int) $regatta->season === $access->currentSeason()
                ? 'results'
                : 'season&season=' . (int) $regatta->season),
            false
        );

        Ui::load($this->getDocument());
        $this->getDocument()->setTitle($regatta->name);

        parent::display($tpl);
    }
}
