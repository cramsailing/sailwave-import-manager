<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Controller;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\Database\DatabaseInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\ServedCopy;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\StandingsCsv;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\ResultsAccess;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\UploadStore;

\defined('_JEXEC') or die;

/**
 * Sends a stored results file to the browser.
 *
 * The file is never run as part of the site. It is sent with a header that makes the browser
 * treat it as an isolated page: scripts run, but they cannot reach the site's cookies or session.
 */
class FileController extends BaseController
{
    public function serve(): void
    {
        $app   = $this->app;
        $store = new UploadStore(Factory::getContainer()->get(DatabaseInterface::class));

        $previewId = $this->input->getInt('upload');

        if ($previewId > 0) {
            $this->preview($previewId, $store);

            return;
        }

        $regatta = $store->regatta($this->input->getInt('id'));
        $upload  = $regatta ? $store->findCurrent((int) $regatta->id, max(1, $this->input->getInt('slot', 1))) : null;

        if (!$regatta || !$upload) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $access = new ResultsAccess($store, ComponentHelper::getParams('com_sailwaveimport'));

        if (!$access->canView((int) $regatta->season, $this->app->getIdentity())) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->send($store, $upload, 'private, max-age=0, must-revalidate');
    }

    /** People who may post can look at a waiting, live or replaced file before it is public. Rejected files are never shown. */
    private function preview(int $uploadId, UploadStore $store): void
    {
        if (!$this->app->getIdentity()->authorise('sailwaveimport.post', 'com_sailwaveimport')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $upload = $store->uploadForPreview($uploadId);

        if (!$upload) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $this->send($store, $upload, 'private, no-store');
    }

    private function send(UploadStore $store, object $upload, string $cacheControl): void
    {
        $app = $this->app;

        // The sha256 names the stored file; the script version is part of the tag because it changes the served copy.
        $csv  = $upload->template_kind === StandingsCsv::KIND;
        $etag = '"' . substr($upload->sha256, 0, 32) . '-' . substr(md5(ServedCopy::script()), 0, 8) . ($csv ? '-' . StandingsCsv::PAGE_VERSION : '') . '"';

        $app->setHeader('Cache-Control', $cacheControl, true);
        $app->setHeader('ETag', $etag, true);

        if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            $app->setHeader('status', '304', true);
            $app->sendHeaders();
            $app->close();
        }

        $stored = $store->content((int) $upload->id);

        if ($stored === null) {
            throw new \RuntimeException(Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        $body = ServedCopy::build($stored, (string) $upload->template_kind, (string) $upload->charset);

        $app->setHeader('Content-Type', ServedCopy::contentType($csv ? 'utf-8' : (string) $upload->charset), true);
        // The isolation: scripts may run, but the page gets an opaque origin, so it cannot read
        // the site's cookies, storage or other pages, even when its own address is opened directly.
        $app->setHeader('Content-Security-Policy', 'sandbox allow-scripts', true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->setHeader('Referrer-Policy', 'no-referrer', true);
        $app->setHeader('Content-Length', (string) strlen($body), true);
        $app->sendHeaders();

        echo $body;
        $app->close();
    }
}
