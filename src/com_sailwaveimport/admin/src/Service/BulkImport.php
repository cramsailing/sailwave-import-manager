<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckOptions;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckRunner;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SearchText;

\defined('_JEXEC') or die;

/**
 * Posts many older results at once: creates the regattas and makes each file the live version.
 *
 * Every file gets the same checks as any other. Nothing is emailed. A batch can be undone as a whole:
 * its uploads carry the batch name, and the regattas it made carry the batch's time.
 */
final class BulkImport
{
    public const SOURCE_TYPE = 'import';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Registry $params,
        private readonly CheckRunner $checks = new CheckRunner(),
    ) {
    }

    /**
     * What an import of this archive would do. Changes nothing.
     *
     * @return array{rows:list<array<string,mixed>>, counts:array{new:int,existing:int,skip:int,error:int,warned:int}}
     *
     * @throws \DomainException with a language key when the archive or its list cannot be read.
     */
    public function plan(BulkArchive $archive): array
    {
        $list = BulkList::parse($archive->list());

        if ($list['error'] !== null) {
            throw new \DomainException($list['error']);
        }

        $maxBytes = max(10, (int) $this->params->get('max_file_kb', 2048)) * 1024;
        $current  = (new ResultsAccess(new UploadStore($this->db), $this->params))->currentSeason();
        $regattas = $this->existingRegattas();
        $stored   = $this->storedFingerprints();
        $planned  = [];
        $seen     = [];
        $rows     = [];
        $counts   = ['new' => 0, 'existing' => 0, 'skip' => 0, 'error' => 0, 'warned' => 0];

        foreach ($list['rows'] as $row) {
            $row += ['action' => 'error', 'reason' => $row['error'], 'warnings' => [], 'regatta_id' => null, 'alias' => ''];

            if ($row['reason'] === null) {
                $row = $this->planRow($row, $archive, $maxBytes, $current, $regattas, $stored, $planned, $seen);
            }

            $counts[$row['action']]++;
            $counts['warned'] += $row['warnings'] !== [] ? 1 : 0;
            $rows[] = $row;
        }

        return ['rows' => $rows, 'counts' => $counts];
    }

    /**
     * Imports everything the plan would, or nothing at all when a line has an error.
     *
     * @return array{batch:string, imported:int, skipped:int}
     */
    public function run(BulkArchive $archive, int $userId, bool $acceptWarnings): array
    {
        $plan = $this->plan($archive);

        if ($plan['counts']['error'] > 0) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_FIX_FIRST');
        }

        if ($plan['counts']['warned'] > 0 && !$acceptWarnings) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_ACCEPT_WARNINGS');
        }

        if ($plan['counts']['new'] + $plan['counts']['existing'] === 0) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_NOTHING');
        }

        $now      = Factory::getDate()->toSql();
        $batch    = $now . ' ' . bin2hex(random_bytes(3));
        $maxBytes = max(10, (int) $this->params->get('max_file_kb', 2048)) * 1024;
        $imported = 0;

        $this->db->transactionStart();

        try {
            foreach ($plan['rows'] as $row) {
                if ($row['action'] === 'skip') {
                    continue;
                }

                $bytes     = (string) $archive->file($row['file'], $maxBytes);
                $regattaId = $row['regatta_id'] ?? $this->insertRegatta($row, $now, $userId);
                $this->insertUpload($row, $regattaId, $bytes, $batch, $now, $userId);
                $imported++;
            }

            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        Logging::action(sprintf('Bulk import %s: %d files by user %d', $batch, $imported, $userId));

        return ['batch' => $batch, 'imported' => $imported, 'skipped' => $plan['counts']['skip']];
    }

    /** @return list<object> Batches that are still stored, newest first: source, files. */
    public function batches(): array
    {
        $type  = self::SOURCE_TYPE;
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('source'))
            ->select('COUNT(*) AS ' . $this->db->quoteName('files'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('source_type') . ' = :type')
            ->group($this->db->quoteName('source'))
            ->order($this->db->quoteName('source') . ' DESC')
            ->bind(':type', $type);

        return $this->db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Removes a batch: the files it posted, and the regattas it created that hold nothing else.
     *
     * @return array{files:int, regattas:int}
     */
    public function undo(string $batch, int $userId): array
    {
        $type = self::SOURCE_TYPE;
        $mine = fn () => $this->db->getQuery(true)
            ->select('DISTINCT ' . $this->db->quoteName('regatta_id'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('source_type') . ' = :type')
            ->where($this->db->quoteName('source') . ' = :batch')
            ->bind(':type', $type)
            ->bind(':batch', $batch);

        $ids = array_values(array_filter(array_map('intval', $this->db->setQuery($mine())->loadColumn())));

        if ($ids === []) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_NO_BATCH');
        }

        $created = substr($batch, 0, 19);

        $this->db->transactionStart();

        try {
            $this->db->setQuery(
                $this->db->getQuery(true)
                    ->delete($this->db->quoteName('#__sailwaveimport_uploads'))
                    ->where($this->db->quoteName('source_type') . ' = :type')
                    ->where($this->db->quoteName('source') . ' = :batch')
                    ->bind(':type', $type)
                    ->bind(':batch', $batch)
            )->execute();
            $files = (int) $this->db->getAffectedRows();

            $this->db->setQuery(
                $this->db->getQuery(true)
                    ->delete($this->db->quoteName('#__sailwaveimport_regattas'))
                    ->whereIn($this->db->quoteName('id'), $ids)
                    ->where($this->db->quoteName('created') . ' = :created')
                    ->where('NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u')
                        . ' WHERE u.regatta_id = ' . $this->db->quoteName('#__sailwaveimport_regattas.id') . ')')
                    ->bind(':created', $created)
            )->execute();
            $regattas = (int) $this->db->getAffectedRows();

            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        Logging::action(sprintf('Bulk import %s undone: %d files, %d regattas, by user %d', $batch, $files, $regattas, $userId));

        return ['files' => $files, 'regattas' => $regattas];
    }

    /**
     * @param array<string,mixed>  $row
     * @param array<string,object> $regattas Keyed "season/alias".
     * @param array<string,true>   $stored   Fingerprints already held.
     * @param array<int,list<string>> $planned Address words taken by earlier lines, by season.
     * @param array<string,true>   $seen     Fingerprints of earlier lines.
     *
     * @return array<string,mixed>
     */
    private function planRow(array $row, BulkArchive $archive, int $maxBytes, int $current, array $regattas, array $stored, array &$planned, array &$seen): array
    {
        $fail = static fn (string $key, string $action = 'error'): array => array_merge($row, ['action' => $action, 'reason' => $key]);

        // A later season would become the current one and hide this season's results.
        if ($row['season'] > $current) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_ERROR_FUTURE');
        }

        $bytes = $archive->file($row['file'], $maxBytes);

        if ($bytes === null) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_ERROR_MISSING');
        }

        $result = $this->checks->run($bytes, new CheckOptions(maxBytes: $maxBytes, regattaName: $row['name'], matchText: '', regattaSeason: $row['season'], standings: $row['kind'] === 'standings'));

        if ($result->isRejected()) {
            $finding = $result->findings[0];

            return array_merge($row, ['action' => 'error', 'reason' => $finding->message, 'params' => $finding->params]);
        }

        $sha = hash('sha256', $bytes);

        if (isset($stored[$sha]) || isset($seen[$sha])) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_SKIP_STORED', 'skip');
        }

        $alias = ApplicationHelper::stringURLSafe($row['name']);

        if ($alias === '') {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_ERROR_NAME');
        }

        $taken    = $planned[$row['season']] ?? [];
        $alias    = substr($alias, 0, 90);
        $alias    = BulkList::freeAlias($alias, $taken);
        $existing = $regattas[$row['season'] . '/' . $alias] ?? null;

        // Never put a regatta's file on a standings entry with the same address word, or the reverse.
        if ($existing && $existing->kind !== $row['kind']) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_ERROR_OTHER_TYPE');
        }

        if ($existing && $existing->has_results) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_SKIP_HAS_RESULTS', 'skip');
        }

        // An unpublished or trashed regatta keeps its address; leave it for a person to sort out.
        if ($existing && (int) $existing->published !== 1) {
            return $fail('COM_SAILWAVEIMPORT_IMPORT_ERROR_UNPUBLISHED');
        }

        $planned[$row['season']][] = $alias;
        $seen[$sha]                = true;

        return array_merge($row, [
            'action'     => $existing ? 'existing' : 'new',
            'reason'     => null,
            'alias'      => $alias,
            'regatta_id' => $existing ? (int) $existing->id : null,
            'warnings'   => array_values(array_map(
                static fn (Finding $f) => ['message' => $f->message, 'params' => $f->params],
                $result->of(Finding::WARN)
            )),
        ]);
    }

    /** @return array<string,object> */
    private function existingRegattas(): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['r.id', 'r.season', 'r.kind', 'r.alias', 'r.published']))
            ->select('EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u')
                . " WHERE u.regatta_id = r.id AND u.state IN ('current', 'withdrawn')) AS has_results")
            ->from($this->db->quoteName('#__sailwaveimport_regattas', 'r'));
        $out = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $r) {
            $out[$r->season . '/' . $r->alias] = $r;
        }

        return $out;
    }

    /** @return array<string,true> */
    private function storedFingerprints(): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('sha256'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->whereIn($this->db->quoteName('state'), VersionRules::DUPLICATE_STATES, ParameterType::STRING);

        return array_fill_keys($this->db->setQuery($query)->loadColumn(), true);
    }

    private function insertRegatta(array $row, string $now, int $userId): int
    {
        // No match text: an old season's regatta is only ever chosen by a person.
        $regatta = (object) [
            'season'       => $row['season'],
            'kind'         => $row['kind'],
            'name'         => $row['name'],
            'alias'        => $row['alias'],
            'regatta_date' => $row['date'],
            'match_text'   => '',
            'published'    => 1,
            'created'      => $now,
            'created_by'   => $userId,
            'modified'     => $now,
        ];

        $this->db->insertObject('#__sailwaveimport_regattas', $regatta, 'id');

        return (int) $regatta->id;
    }

    private function insertUpload(array $row, int $regattaId, string $bytes, string $batch, string $now, int $userId): void
    {
        $result = $this->checks->run($bytes, new CheckOptions(maxBytes: strlen($bytes), regattaName: $row['name'], matchText: '', regattaSeason: $row['season'], standings: $row['kind'] === 'standings'));
        $parsed = $result->parsed;
        $json   = static fn (array $data): string => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        $text    = SearchText::extract($bytes);
        $slot    = 1;
        $state   = UploadService::CURRENT;
        $type    = self::SOURCE_TYPE;
        $name    = substr(basename($row['file']), 0, 255);
        $sha     = hash('sha256', $bytes);
        $size    = strlen($bytes);
        $charset = $parsed->charset;
        $kind    = $parsed->templateKind;
        $summary = $json($parsed->toArray());
        $notes   = $json(array_map(static fn (Finding $f) => $f->toArray(), $result->findings));

        $query = $this->db->getQuery(true)
            ->insert($this->db->quoteName('#__sailwaveimport_uploads'))
            ->columns($this->db->quoteName(['regatta_id', 'slot', 'state', 'source_type', 'source', 'original_name', 'received', 'sha256', 'size', 'charset', 'template_kind', 'summary', 'warnings', 'decided_by', 'decided', 'search_text', 'content']))
            ->values(':regatta, :slot, :state, :stype, :src, :name, :received, :sha, :size, :charset, :kind, :summary, :warnings, :by, :decided, :text, :content')
            ->bind(':regatta', $regattaId, ParameterType::INTEGER)
            ->bind(':slot', $slot, ParameterType::INTEGER)
            ->bind(':state', $state)
            ->bind(':stype', $type)
            ->bind(':src', $batch)
            ->bind(':name', $name)
            ->bind(':received', $now)
            ->bind(':sha', $sha)
            ->bind(':size', $size, ParameterType::INTEGER)
            ->bind(':charset', $charset)
            ->bind(':kind', $kind)
            ->bind(':summary', $summary)
            ->bind(':warnings', $notes)
            ->bind(':by', $userId, ParameterType::INTEGER)
            ->bind(':decided', $now)
            ->bind(':text', $text)
            ->bind(':content', $bytes, ParameterType::LARGE_OBJECT);

        $this->db->setQuery($query)->execute();
    }
}
