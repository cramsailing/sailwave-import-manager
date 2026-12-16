<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\View\Import;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Controller\ImportController;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\BulkImport;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    /** The last check's report, or null. */
    public ?array $report = null;

    /** @var list<object> */
    public array $batches = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        if (!$app->getIdentity()->authorise('sailwaveimport.manage', 'com_sailwaveimport')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // The messages of a rejected file are the public pages' strings.
        $app->getLanguage()->load('com_sailwaveimport', JPATH_SITE . '/components/com_sailwaveimport');

        $this->report  = $app->getUserState(ImportController::REPORT);
        $this->batches = (new BulkImport(Factory::getContainer()->get(DatabaseInterface::class), ComponentHelper::getParams('com_sailwaveimport')))->batches();

        ToolbarHelper::title(Text::_('COM_SAILWAVEIMPORT_IMPORT_TITLE'), 'upload');

        parent::display($tpl);
    }
}
