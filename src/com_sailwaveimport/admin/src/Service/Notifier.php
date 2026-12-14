<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Sends the "results are waiting", "rejected" and "posted" emails to the people set in the options.
 *
 * Mail trouble never stops the work it reports on: a failure is logged and the file is still handled.
 */
final class Notifier
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Registry $params)
    {
    }

    public function arrived(int $uploadId, bool $autoWasOn = false): void
    {
        $this->guard(function () use ($uploadId, $autoWasOn) {
            $u = $this->load($uploadId);

            if (!$u) {
                return;
            }

            $summary = $u->summary ? (json_decode((string) $u->summary, true) ?: []) : [];
            $mail    = $this->builder()->arrived([
                'regattaName'  => $u->regatta_name,
                'source'       => $u->source,
                'sourceType'   => $u->source_type,
                'originalName' => $u->original_name,
                'event'        => trim(($summary['event'] ?? '') . (($summary['venue'] ?? '') !== '' ? ' - ' . $summary['venue'] : '')),
                'statusLine'   => $this->statusLine($summary),
                'raceCount'    => $summary['raceCount'] ?? 0,
                'autoHeld'     => $autoWasOn,
                'notes'        => $this->findings((string) $u->warnings, ['warn', 'hold', 'info']),
                'reviewUrl'    => $this->url('index.php?option=com_sailwaveimport&view=review&id=' . $uploadId),
            ]);

            $this->send($mail);
        });
    }

    /** Only files that came by FTP are reported as rejected: someone using the form sees the reason at once. */
    public function rejected(int $uploadId): void
    {
        $this->guard(function () use ($uploadId) {
            $u = $this->load($uploadId);

            if (!$u || $u->source_type !== 'ftp') {
                return;
            }

            $this->send($this->builder()->rejected([
                'source'       => $u->source,
                'sourceType'   => $u->source_type,
                'originalName' => $u->original_name,
                'reasons'      => $this->findings((string) $u->warnings, ['reject']),
            ]));
        });
    }

    /** @param string $action 'published', 'restored' (an earlier or taken-down version put back) or 'automatic' */
    public function posted(int $uploadId, string $action, string $byName): void
    {
        $this->guard(function () use ($uploadId, $action, $byName) {
            $u = $this->load($uploadId);

            if (!$u || $u->regatta_id === null) {
                return;
            }

            $summary = $u->summary ? (json_decode((string) $u->summary, true) ?: []) : [];
            $this->send($this->builder()->posted([
                'regattaName' => $u->regatta_name,
                'action'      => $action,
                'byName'      => $byName,
                'statusLine'  => $this->statusLine($summary),
                'raceCount'   => $summary['raceCount'] ?? 0,
                'regattaUrl'  => $this->url('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $u->season . '&id=' . (int) $u->regatta_id),
                'undoUrl'     => $this->url('index.php?option=com_sailwaveimport&view=post'),
            ]));
        });
    }

    public function takenDown(int $uploadId, string $byName): void
    {
        $this->guard(function () use ($uploadId, $byName) {
            $u = $this->load($uploadId);

            if (!$u || $u->regatta_id === null) {
                return;
            }

            $this->send($this->builder()->takenDown([
                'regattaName' => $u->regatta_name,
                'byName'      => $byName,
                'regattaUrl'  => $this->url('index.php?option=com_sailwaveimport&view=regatta&season=' . (int) $u->season . '&id=' . (int) $u->regatta_id),
                'postUrl'     => $this->url('index.php?option=com_sailwaveimport&view=post'),
            ]));
        });
    }

    /** @param object $upload The deleted row as UploadService::delete() returned it (it is gone from the database). */
    public function deleted(object $upload, string $byName): void
    {
        $this->guard(function () use ($upload, $byName) {
            $name = null;

            if ($upload->regatta_id !== null) {
                $rid  = (int) $upload->regatta_id;
                $name = $this->db->setQuery(
                    $this->db->getQuery(true)
                        ->select($this->db->quoteName('name'))
                        ->from($this->db->quoteName('#__sailwaveimport_regattas'))
                        ->where($this->db->quoteName('id') . ' = :id')
                        ->bind(':id', $rid, \Joomla\Database\ParameterType::INTEGER)
                )->loadResult();
            }

            $builder = $this->builder();

            $this->send($builder->deleted([
                'regattaName'  => $name,
                'originalName' => (string) $upload->original_name,
                'stateLabel'   => Text::_('COM_SAILWAVEIMPORT_UPLOAD_STATE_' . strtoupper((string) $upload->state)),
                'byName'       => $byName,
            ]));
        });
    }

    /** @return list<string> Addresses from the chosen user groups and the extra list, once each. */
    public function recipients(): array
    {
        $addresses = [];
        $groups    = array_values(array_filter(array_map('intval', (array) $this->params->get('notify_groups', []))));

        if ($groups !== []) {
            $query = $this->db->getQuery(true)
                ->select('DISTINCT ' . $this->db->quoteName('u.email'))
                ->from($this->db->quoteName('#__users', 'u'))
                ->join('INNER', $this->db->quoteName('#__user_usergroup_map', 'm') . ' ON m.user_id = u.id')
                ->where($this->db->quoteName('u.block') . ' = 0')
                ->whereIn($this->db->quoteName('m.group_id'), $groups);
            $addresses = $this->db->setQuery($query)->loadColumn() ?: [];
        }

        foreach (preg_split('/[\s,;]+/', (string) $this->params->get('notify_emails', ''), -1, PREG_SPLIT_NO_EMPTY) as $extra) {
            $addresses[] = $extra;
        }

        $seen = [];

        foreach ($addresses as $address) {
            $address = trim((string) $address);

            if (MailHelper::isEmailAddress($address)) {
                $seen[strtolower($address)] = $address;
            }
        }

        return array_values($seen);
    }

    private function send(array $mail): void
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return;
        }

        $failed = 0;

        foreach ($recipients as $address) {
            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mailer->addRecipient($address);
            $mailer->setSubject($mail['subject']);
            $mailer->setBody($mail['body']);
            $mailer->isHtml(false);

            // Joomla's mailer may return false rather than throw. Keep going so one bad address does not
            // stop the others, then report once.
            if ($mailer->Send() !== true) {
                $failed++;
            }
        }

        if ($failed > 0) {
            throw new \RuntimeException($failed . ' of ' . count($recipients) . ' emails were not accepted by the mail system');
        }
    }

    private function builder(): NotificationBuilder
    {
        Factory::getApplication()->getLanguage()->load('com_sailwaveimport', JPATH_SITE);

        return new NotificationBuilder(static fn (string $key, string ...$p): string => $p === [] ? Text::_($key) : Text::sprintf($key, ...$p));
    }

    private function load(int $uploadId): ?object
    {
        $query = $this->db->getQuery(true)
            ->select('u.id, u.regatta_id, u.source_type, u.source, u.original_name, u.summary, u.warnings, r.name AS regatta_name, r.season')
            ->from($this->db->quoteName('#__sailwaveimport_uploads', 'u'))
            ->join('LEFT', $this->db->quoteName('#__sailwaveimport_regattas', 'r') . ' ON r.id = u.regatta_id')
            ->where($this->db->quoteName('u.id') . ' = :id')
            ->bind(':id', $uploadId, \Joomla\Database\ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    /** @param array<string,mixed> $summary */
    private function statusLine(array $summary): string
    {
        return match ($summary['statusKind'] ?? '') {
            'final'       => Text::_('COM_SAILWAVEIMPORT_FINAL'),
            'provisional' => Text::_('COM_SAILWAVEIMPORT_PROVISIONAL'),
            default       => '',
        };
    }

    /**
     * @param list<string> $severities
     *
     * @return list<string> The stored findings of those kinds, in plain words.
     */
    private function findings(string $json, array $severities): array
    {
        Factory::getApplication()->getLanguage()->load('com_sailwaveimport', JPATH_SITE);

        $out = [];

        foreach (json_decode($json, true) ?: [] as $f) {
            if (in_array($f['severity'] ?? '', $severities, true)) {
                $out[] = Text::sprintf((string) $f['message'], ...array_map('strval', (array) ($f['params'] ?? [])));
            }
        }

        return $out;
    }

    private function url(string $relative): string
    {
        // From the command line (cron), Uri::root() builds from the script name and gives a wrong address.
        // The console application copies --live-site (or the site's own live_site setting) into these
        // server values, so the site address is read from them.
        $app = Factory::getApplication();

        if ($app instanceof \Joomla\CMS\Application\ConsoleApplication) {
            $base = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '');
        } else {
            $base = Uri::root();
        }

        return rtrim($base, '/') . '/' . $relative;
    }

    private function guard(callable $work): void
    {
        try {
            $work();
        } catch (\Throwable $e) {
            Logging::warn('Sailwave email not sent: ' . $e->getMessage());
        }
    }
}
