<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Controller;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\BulkArchive;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\BulkImport;

\defined('_JEXEC') or die;

/** The actions of the Import screen. Each needs a token and the permission to manage regattas. */
class ImportController extends BaseController
{
    public const REPORT = 'com_sailwaveimport.import.report';

    /** Reports what the zip would do, changing nothing. */
    public function check(): void
    {
        $this->withArchive(function (BulkImport $import, BulkArchive $archive): void {
            $plan = $import->plan($archive);

            $this->app->setUserState(self::REPORT, $plan);
            $this->back(Text::_('COM_SAILWAVEIMPORT_IMPORT_CHECKED'));
        });
    }

    public function import(): void
    {
        $this->withArchive(function (BulkImport $import, BulkArchive $archive): void {
            $this->app->setUserState(self::REPORT, $import->plan($archive));

            $done = $import->run($archive, (int) $this->app->getIdentity()->id, $this->input->getInt('accept') === 1);

            $this->app->setUserState(self::REPORT, null);
            $this->back(Text::sprintf('COM_SAILWAVEIMPORT_IMPORT_DONE', $done['imported'], $done['skipped']));
        });
    }

    public function undo(): void
    {
        $this->guard();

        if ($this->input->getInt('confirm') !== 1) {
            $this->back(Text::_('COM_SAILWAVEIMPORT_IMPORT_ERROR_CONFIRM_UNDO'), 'error');

            return;
        }

        try {
            $done = $this->service()->undo($this->input->getString('batch', ''), (int) $this->app->getIdentity()->id);
        } catch (\DomainException $e) {
            $this->back(Text::_($e->getMessage()), 'error');

            return;
        }

        $this->back(Text::sprintf('COM_SAILWAVEIMPORT_IMPORT_UNDONE', $done['files'], $done['regattas']));
    }

    private function guard(): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('sailwaveimport.manage', 'com_sailwaveimport')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function service(): BulkImport
    {
        return new BulkImport(Factory::getContainer()->get(DatabaseInterface::class), ComponentHelper::getParams('com_sailwaveimport'));
    }

    private function withArchive(callable $action): void
    {
        $this->guard();
        $this->app->setUserState(self::REPORT, null);

        $file = $this->input->files->get('archive', [], 'raw');

        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $this->back(Text::_('COM_SAILWAVEIMPORT_IMPORT_ERROR_NO_FILE'), 'error');

            return;
        }

        try {
            $action($this->service(), BulkArchive::open((string) $file['tmp_name']));
        } catch (\DomainException $e) {
            $this->back(Text::_($e->getMessage()), 'error');
        }
    }

    private function back(string $message, string $type = 'message'): void
    {
        $this->setRedirect(Route::_('index.php?option=com_sailwaveimport&view=import', false), $message, $type);
    }
}
