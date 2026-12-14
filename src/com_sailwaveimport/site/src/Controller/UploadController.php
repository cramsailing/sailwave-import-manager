<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\IngestResult;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\Logging;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\PickupFactory;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadService;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\CheckNowMessage;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Gate;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\Services;

\defined('_JEXEC') or die;

/** The actions behind the Post Results screens. Every one needs a valid token and the posting permission. */
class UploadController extends BaseController
{
    private function guard(): UploadService
    {
        $this->checkToken();
        Gate::requirePost($this->app);

        return Services::uploads();
    }

    private function postUrl(): string
    {
        return Route::_('index.php?option=com_sailwaveimport&view=post', false);
    }

    private function reviewUrl(int $id): string
    {
        return Route::_('index.php?option=com_sailwaveimport&view=review&id=' . $id, false);
    }

    /** The upload form. */
    public function save(): void
    {
        $service = $this->guard();
        $user    = $this->app->getIdentity();
        $back    = Route::_('index.php?option=com_sailwaveimport&view=upload', false);

        if ($service->rateLimited((int) $user->id)) {
            $this->setRedirect($back, Text::_('COM_SAILWAVEIMPORT_ERROR_RATE_LIMIT'), 'error');

            return;
        }

        $file = $this->input->files->get('file', [], 'raw');

        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $this->setRedirect($back, Text::_('COM_SAILWAVEIMPORT_ERROR_NO_FILE'), 'error');

            return;
        }

        // Read the file as data only. It is never moved into a web-reachable folder or run.
        $limit = max(10, (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_sailwaveimport')->get('max_file_kb', 2048)) * 1024;
        $bytes = (string) file_get_contents((string) $file['tmp_name'], false, null, 0, $limit + 1);

        $regattaId = $this->input->getInt('regatta_id') ?: null;
        $result    = $service->ingest($bytes, 'form', (string) $user->id, (string) ($file['name'] ?? ''), $regattaId);

        if ($result->outcome === IngestResult::REJECTED) {
            $reasons = array_map(static fn ($f) => Text::sprintf($f->message, ...$f->params), $result->findings);
            $this->setRedirect($back, Text::sprintf('COM_SAILWAVEIMPORT_REJECTED', implode(' ', $reasons)), 'error');

            return;
        }

        if ($result->outcome === IngestResult::DUPLICATE) {
            $this->setRedirect($this->reviewUrl($result->uploadId), Text::_('COM_SAILWAVEIMPORT_DUPLICATE'), 'notice');

            return;
        }

        Services::notifier()->arrived($result->uploadId);
        $this->setRedirect($this->reviewUrl($result->uploadId), Text::_('COM_SAILWAVEIMPORT_RECEIVED'), 'message');
    }

    public function assign(): void
    {
        $service = $this->guard();
        $id      = $this->input->getInt('id');

        $this->run(fn () => $service->assign($id, $this->input->getInt('regatta_id') ?: null), $this->reviewUrl($id), null);
    }

    public function publish(): void
    {
        $service = $this->guard();
        $id      = $this->input->getInt('id');

        $this->run(
            function () use ($service, $id) {
                $service->publish($id, (int) $this->app->getIdentity()->id, $this->input->getInt('regatta_id') ?: null, $this->input->getInt('acknowledge') === 1);
                Services::notifier()->posted($id, 'published', (string) $this->app->getIdentity()->name);
            },
            $this->postUrl(),
            'COM_SAILWAVEIMPORT_PUBLISHED',
            $this->reviewUrl($id)
        );
    }

    public function discard(): void
    {
        $service = $this->guard();

        $this->run(fn () => $service->discard($this->input->getInt('id'), (int) $this->app->getIdentity()->id), $this->postUrl(), 'COM_SAILWAVEIMPORT_DISCARDED');
    }

    public function restore(): void
    {
        $service = $this->guard();

        $id = $this->input->getInt('id');

        $this->run(
            function () use ($service, $id) {
                $service->restore($id, (int) $this->app->getIdentity()->id, Gate::canManage($this->app));
                Services::notifier()->posted($id, 'restored', (string) $this->app->getIdentity()->name);
            },
            $this->postUrl(),
            'COM_SAILWAVEIMPORT_RESTORED'
        );
    }

    /** Takes the live results off the public page. The file is kept and can be put back. */
    public function takedown(): void
    {
        $service = $this->guard();
        $id      = $this->input->getInt('id');
        $user    = $this->app->getIdentity();

        $this->run(
            function () use ($service, $id, $user) {
                $service->takeDown($id, (int) $user->id, $this->input->getInt('confirm') === 1);
                Services::notifier()->takenDown($id, (string) $user->name);
            },
            $this->postUrl(),
            'COM_SAILWAVEIMPORT_TAKEN_DOWN',
            $this->reviewUrl($id)
        );
    }

    /** Deletes a stored version that is not live, for good. Needs the manage permission as well. */
    public function delete(): void
    {
        $service = $this->guard();
        $id      = $this->input->getInt('id');
        $user    = $this->app->getIdentity();

        $this->run(
            function () use ($service, $id, $user) {
                $deleted = $service->delete($id, (int) $user->id, Gate::canManage($this->app), $this->input->getInt('confirm') === 1);
                Services::notifier()->deleted($deleted, (string) $user->name);
            },
            $this->postUrl(),
            'COM_SAILWAVEIMPORT_DELETED',
            $this->reviewUrl($id)
        );
    }

    /**
     * "Check for new files now": runs the inbox pickup at once instead of waiting for the scheduler.
     * The pickup itself keeps the still-arriving wait, refuses to run alongside another run, and spaces
     * these checks out for the whole site.
     */
    public function checknow(): void
    {
        $this->checkToken();
        Gate::requirePost($this->app);

        $report = PickupFactory::create()->runNow();
        $counts = array_intersect_key($report, array_flip(['busy', 'too_soon', 'taken', 'waiting', 'auto_posted', 'rejected', 'duplicates', 'still_arriving', 'errors']));

        Logging::action('Check for new files by user ' . (int) $this->app->getIdentity()->id . ': ' . json_encode($counts));

        $message = CheckNowMessage::build($report);
        $text    = implode(' ', array_map(static fn (array $p): string => isset($p[1]) ? Text::plural($p[0], $p[1]) : Text::_($p[0]), $message['parts']));

        $this->setRedirect($this->postUrl(), $text, $message['type']);
    }

    /** Runs an action; a DomainException's language key is shown to the person. */
    private function run(callable $action, string $okUrl, ?string $okMessage, ?string $failUrl = null): void
    {
        try {
            $action();
        } catch (\DomainException $e) {
            $this->setRedirect($failUrl ?? $okUrl, Text::_($e->getMessage()), 'error');

            return;
        }

        $this->setRedirect($okUrl, $okMessage ? Text::_($okMessage) : '', 'message');
    }
}
