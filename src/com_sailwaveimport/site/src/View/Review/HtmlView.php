<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\View\Review;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckResult;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Ui;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Services;

\defined('_JEXEC') or die;

/**
 * The check: what the file is, what is wrong with it, how it will look, and the buttons to publish or discard.
 * For a file that is no longer waiting it is where it is taken down, put back or deleted.
 */
class HtmlView extends BaseHtmlView
{
    public object $upload;

    public ?CheckResult $result = null;

    public ?object $current = null;

    /** @var array<int,list<object>> Regattas to choose from, keyed by season. */
    public array $regattas = [];

    public ?int $regattaId = null;

    public string $previewUrl = '';

    /** True when this person may also put back older versions and delete stored ones. */
    public bool $canManage = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        Gate::requirePost($app);

        $service = Services::uploads();
        $upload  = $service->upload($app->getInput()->getInt('id'));

        if (!$upload) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $this->upload    = $upload;
        $this->canManage = Gate::canManage($app);
        $this->regattaId = $upload->regatta_id === null ? null : (int) $upload->regatta_id;
        $this->regattas  = $service->choices();

        if ($upload->state !== 'rejected') {
            $this->result  = $service->checkStored((int) $upload->id, $this->regattaId);
            $this->current = $this->regattaId !== null ? $service->currentFacts($this->regattaId) : null;

            $this->previewUrl = Route::_('index.php?option=com_sailwaveimport&task=file.serve&upload=' . (int) $upload->id . '&v=' . substr($upload->sha256, 0, 12), false);
            $this->getDocument()->getWebAssetManager()->useScript('com_sailwaveimport.frame');
        }

        Ui::load($this->getDocument());
        $this->getDocument()->setTitle(\Joomla\CMS\Language\Text::_('COM_SAILWAVEIMPORT_REVIEW_TITLE'));

        parent::display($tpl);
    }
}
