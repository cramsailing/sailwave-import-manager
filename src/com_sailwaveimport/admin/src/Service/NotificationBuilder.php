<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

/**
 * Writes the emails. Plain text, no Joomla calls: the translator is passed in so this can be tested.
 *
 * @phpstan-type Translator callable(string, string...): string
 */
final class NotificationBuilder
{
    /** @param callable(string, string...): string $t */
    public function __construct(private $t)
    {
    }

    /**
     * @param array<string,mixed> $f regattaName, source, sourceType, originalName, event, statusLine, raceCount,
     *                               notes (list<string>), reviewUrl
     *
     * @return array{subject:string,body:string}
     */
    public function arrived(array $f): array
    {
        $t     = $this->t;
        $label = (string) ($f['regattaName'] ?: $t('COM_SAILWAVEIMPORT_MAIL_UNASSIGNED'));
        $lines = [
            $t('COM_SAILWAVEIMPORT_MAIL_ARRIVED_INTRO', $label),
            '',
            $t('COM_SAILWAVEIMPORT_MAIL_FROM', $this->from($f)),
            $t('COM_SAILWAVEIMPORT_MAIL_FILE', (string) $f['originalName']),
        ];

        if (($f['event'] ?? '') !== '') {
            $lines[] = $t('COM_SAILWAVEIMPORT_MAIL_EVENT', (string) $f['event']);
        }

        if (($f['statusLine'] ?? '') !== '') {
            $lines[] = $t('COM_SAILWAVEIMPORT_MAIL_STATUS', (string) $f['statusLine'], (string) (int) ($f['raceCount'] ?? 0));
        }

        if (!empty($f['autoHeld'])) {
            $lines[] = '';
            $lines[] = $t('COM_SAILWAVEIMPORT_MAIL_AUTO_HELD');
        }

        $lines = array_merge($lines, $this->notes($f), ['', $t('COM_SAILWAVEIMPORT_MAIL_CHECK_LINK'), (string) $f['reviewUrl'], '', $t('COM_SAILWAVEIMPORT_MAIL_NOTHING_PUBLIC')]);

        return ['subject' => $t('COM_SAILWAVEIMPORT_MAIL_ARRIVED_SUBJECT', $label), 'body' => implode("\n", $lines)];
    }

    /**
     * @param array<string,mixed> $f source, originalName, reasons (list<string>)
     *
     * @return array{subject:string,body:string}
     */
    public function rejected(array $f): array
    {
        $t     = $this->t;
        $lines = [
            $t('COM_SAILWAVEIMPORT_MAIL_REJECTED_INTRO'),
            '',
            $t('COM_SAILWAVEIMPORT_MAIL_FROM', $this->from($f)),
            $t('COM_SAILWAVEIMPORT_MAIL_FILE', (string) $f['originalName']),
            '',
        ];

        foreach ((array) ($f['reasons'] ?? []) as $reason) {
            $lines[] = '- ' . $reason;
        }

        $lines[] = '';
        $lines[] = $t('COM_SAILWAVEIMPORT_MAIL_REJECTED_ADVICE');

        return ['subject' => $t('COM_SAILWAVEIMPORT_MAIL_REJECTED_SUBJECT'), 'body' => implode("\n", $lines)];
    }

    /**
     * @param array<string,mixed> $f regattaName, action ('published'|'restored'), byName, statusLine, raceCount,
     *                               regattaUrl, undoUrl
     *
     * @return array{subject:string,body:string}
     */
    public function posted(array $f): array
    {
        $t      = $this->t;
        $suffix = match ($f['action']) {
            'restored'  => 'RESTORED',
            'automatic' => 'AUTOMATIC',
            default     => 'PUBLISHED',
        };
        $lines  = [
            $t('COM_SAILWAVEIMPORT_MAIL_POSTED_INTRO_' . $suffix, (string) $f['regattaName'], (string) $f['byName']),
        ];

        if (($f['statusLine'] ?? '') !== '') {
            $lines[] = $t('COM_SAILWAVEIMPORT_MAIL_STATUS', (string) $f['statusLine'], (string) (int) ($f['raceCount'] ?? 0));
        }

        array_push(
            $lines,
            '',
            $t('COM_SAILWAVEIMPORT_MAIL_SEE_PAGE'),
            (string) $f['regattaUrl'],
            '',
            $t('COM_SAILWAVEIMPORT_MAIL_UNDO'),
            (string) $f['undoUrl']
        );

        return ['subject' => $t('COM_SAILWAVEIMPORT_MAIL_POSTED_SUBJECT_' . $suffix, (string) $f['regattaName']), 'body' => implode("\n", $lines)];
    }

    /**
     * The live results were taken off the site. The file is kept and can be put back.
     *
     * @param array<string,mixed> $f regattaName, byName, regattaUrl, postUrl
     *
     * @return array{subject:string,body:string}
     */
    public function takenDown(array $f): array
    {
        $t = $this->t;

        return [
            'subject' => $t('COM_SAILWAVEIMPORT_MAIL_TAKEN_DOWN_SUBJECT', (string) $f['regattaName']),
            'body'    => implode("\n", [
                $t('COM_SAILWAVEIMPORT_MAIL_TAKEN_DOWN_INTRO', (string) $f['regattaName'], (string) $f['byName']),
                '',
                $t('COM_SAILWAVEIMPORT_MAIL_SEE_PAGE'),
                (string) $f['regattaUrl'],
                '',
                $t('COM_SAILWAVEIMPORT_MAIL_PUT_BACK'),
                (string) $f['postUrl'],
            ]),
        ];
    }

    /**
     * A stored version was deleted for good. Says which regatta and file, never what was in it.
     *
     * @param array<string,mixed> $f regattaName (or null), originalName, stateLabel, byName
     *
     * @return array{subject:string,body:string}
     */
    public function deleted(array $f): array
    {
        $t     = $this->t;
        $label = (string) ($f['regattaName'] ?: $t('COM_SAILWAVEIMPORT_MAIL_UNASSIGNED'));

        return [
            'subject' => $t('COM_SAILWAVEIMPORT_MAIL_DELETED_SUBJECT', $label),
            'body'    => implode("\n", [
                $t('COM_SAILWAVEIMPORT_MAIL_DELETED_INTRO', $label, (string) $f['byName']),
                '',
                $t('COM_SAILWAVEIMPORT_MAIL_FILE', (string) $f['originalName']),
                $t('COM_SAILWAVEIMPORT_MAIL_WAS', (string) $f['stateLabel']),
                '',
                $t('COM_SAILWAVEIMPORT_MAIL_DELETED_NOTE'),
            ]),
        ];
    }

    /** @param array<string,mixed> $f */
    private function from(array $f): string
    {
        $t = $this->t;

        return ($f['sourceType'] ?? '') === 'form'
            ? $t('COM_SAILWAVEIMPORT_MAIL_FROM_FORM', (string) $f['source'])
            : $t('COM_SAILWAVEIMPORT_MAIL_FROM_FTP', (string) $f['source']);
    }

    /**
     * @param array<string,mixed> $f
     *
     * @return list<string>
     */
    private function notes(array $f): array
    {
        $notes = (array) ($f['notes'] ?? []);

        if ($notes === []) {
            return [];
        }

        $t = $this->t;

        return array_merge(['', $t('COM_SAILWAVEIMPORT_MAIL_NOTES')], array_map(static fn ($n) => '- ' . $n, $notes));
    }
}
