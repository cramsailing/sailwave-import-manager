<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckOptions;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckResult;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\CheckRunner;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\Finding;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SearchText;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\RegattaMatcher;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SailwaveParser;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\StandingsCsv;
use SailwaveImportManager\Component\SailwaveImport\Site\Service\OnSiteGroups;

\defined('_JEXEC') or die;

/**
 * Everything that happens to an uploaded file: arrival, review, publishing, undo, taking down,
 * discarding and deleting.
 *
 * Both the upload form and the FTP pickup call ingest(), so a file gets the same checks either way.
 * Errors that a person should read are thrown as DomainException carrying a language key.
 */
final class UploadService
{
    public const WAITING  = 'waiting';
    public const CURRENT  = 'current';
    public const REPLACED = 'replaced';
    public const REJECTED = 'rejected';
    /** Taken off the public page by a person; kept so it can be put back. */
    public const WITHDRAWN = VersionRules::WITHDRAWN;

    private const NO_BYTES = ['content'];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Registry $params,
        private readonly CheckRunner $checks = new CheckRunner(),
    ) {
    }

    // ---------------------------------------------------------------- arrival

    public function ingest(string $bytes, string $sourceType, string $source, string $originalName, ?int $regattaId = null): IngestResult
    {
        $sha = hash('sha256', $bytes);

        $existing = $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName(['id', 'regatta_id', 'warnings']))
                ->from($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('sha256') . ' = :sha')
                ->whereIn($this->db->quoteName('state'), VersionRules::DUPLICATE_STATES, ParameterType::STRING)
                ->order($this->db->quoteName('id') . ' DESC')
                ->bind(':sha', $sha),
            0,
            1
        )->loadObject();

        if ($existing && !$this->nowStandings($existing, $regattaId)) {
            return new IngestResult(IngestResult::DUPLICATE, (int) $existing->id, $existing->regatta_id === null ? null : (int) $existing->regatta_id, []);
        }

        $result = $this->check($bytes, $regattaId);

        if ($regattaId === null && $result->parsed !== null && $result->parsed->isSailwave) {
            $regattaId = (new RegattaMatcher())->find(
                $result->parsed,
                $this->matchCandidates(),
                (new ResultsAccess(new UploadStore($this->db), $this->params))->currentSeason()
            );

            if ($regattaId !== null) {
                $result = $this->check($bytes, $regattaId);
            }
        }

        $state  = $result->isRejected() ? self::REJECTED : self::WAITING;
        $parsed = $result->parsed;
        $now    = Factory::getDate()->toSql();
        $size   = strlen($bytes);
        $kind   = $parsed ? $parsed->templateKind : '';
        $chars  = $parsed ? $parsed->charset : '';
        $sum    = $parsed ? $this->json($parsed->toArray()) : null;
        $warn   = $this->json(array_map(static fn (Finding $f) => $f->toArray(), $result->findings));
        // A rejected file is never searched, so it is not read for text.
        $text   = match (true) {
            $state === self::REJECTED    => null,
            $kind === StandingsCsv::KIND => StandingsCsv::searchText($bytes),
            default                      => SearchText::extract($bytes),
        };
        $slot   = 1;
        $type   = substr($sourceType, 0, 8);
        $src    = substr($source, 0, 255);
        $name   = substr($originalName, 0, 255);

        $query = $this->db->getQuery(true)
            ->insert($this->db->quoteName('#__sailwaveimport_uploads'))
            ->columns($this->db->quoteName(['regatta_id', 'slot', 'state', 'source_type', 'source', 'original_name', 'received', 'sha256', 'size', 'charset', 'template_kind', 'summary', 'warnings', 'search_text', 'content']))
            ->values(':regatta, :slot, :state, :stype, :src, :name, :received, :sha, :size, :charset, :kind, :summary, :warnings, :text, :content')
            ->bind(':regatta', $regattaId, $regattaId === null ? ParameterType::NULL : ParameterType::INTEGER)
            ->bind(':slot', $slot, ParameterType::INTEGER)
            ->bind(':state', $state)
            ->bind(':stype', $type)
            ->bind(':src', $src)
            ->bind(':name', $name)
            ->bind(':received', $now)
            ->bind(':sha', $sha)
            ->bind(':size', $size, ParameterType::INTEGER)
            ->bind(':charset', $chars)
            ->bind(':kind', $kind)
            ->bind(':summary', $sum, $sum === null ? ParameterType::NULL : ParameterType::STRING)
            ->bind(':warnings', $warn)
            ->bind(':text', $text, $text === null ? ParameterType::NULL : ParameterType::STRING)
            ->bind(':content', $bytes, ParameterType::LARGE_OBJECT);

        $this->db->setQuery($query)->execute();

        return new IngestResult($state === self::REJECTED ? IngestResult::REJECTED : IngestResult::WAITING, (int) $this->db->insertid(), $regattaId, $result->findings);
    }

    /**
     * A CSV file sent without choosing the standings entry is turned away. Sending the same file again
     * with the entry chosen is the right thing to do, so it must not count as already received.
     * A file a person discarded still does.
     */
    private function nowStandings(object $existing, ?int $regattaId): bool
    {
        if ($regattaId === null || (new UploadStore($this->db))->regatta($regattaId)?->kind !== 'standings') {
            return false;
        }

        $refused = array_column(json_decode((string) $existing->warnings, true) ?: [], 'severity');

        return in_array(Finding::REJECT, $refused, true);
    }

    /** True when this person has already sent as many files through the form this hour as the option allows. */
    public function rateLimited(int $userId): bool
    {
        $limit = max(1, (int) $this->params->get('form_rate_limit', 10));
        $since = Factory::getDate('-1 hour')->toSql();
        $uid   = (string) $userId;

        $count = (int) $this->db->setQuery(
            $this->db->getQuery(true)
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('source_type') . " = 'form'")
                ->where($this->db->quoteName('source') . ' = :uid')
                ->where($this->db->quoteName('received') . ' >= :since')
                ->bind(':uid', $uid)
                ->bind(':since', $since)
        )->loadResult();

        return $count >= $limit;
    }

    /** Removes waiting and rejected files older than the retention period. Live and earlier versions are never touched. */
    public function purgeOld(int $days): int
    {
        $before = Factory::getDate('-' . max(1, $days) . ' days')->toSql();

        $this->db->setQuery(
            $this->db->getQuery(true)
                ->delete($this->db->quoteName('#__sailwaveimport_uploads'))
                ->whereIn($this->db->quoteName('state'), [self::WAITING, self::REJECTED], ParameterType::STRING)
                ->where($this->db->quoteName('received') . ' < :before')
                ->bind(':before', $before)
        )->execute();

        return (int) $this->db->getAffectedRows();
    }

    // ----------------------------------------------------------------- review

    /** Runs the checks on a stored file, against the regatta it is (or would be) assigned to. */
    public function checkStored(int $uploadId, ?int $regattaId): ?CheckResult
    {
        $bytes = $this->content($uploadId);

        return $bytes === null ? null : $this->check($bytes, $regattaId);
    }

    public function upload(int $id): ?object
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(array_diff($this->columns(), self::NO_BYTES)))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    public function content(int $id): ?string
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('content'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $content = $this->db->setQuery($query)->loadResult();

        return $content === null ? null : (string) $content;
    }

    /** @return list<object> Waiting files, oldest first, with the regatta name when assigned. */
    public function waiting(): array
    {
        $query = $this->db->getQuery(true)
            ->select('u.id, u.regatta_id, u.source_type, u.source, u.original_name, u.received, u.template_kind, u.warnings, u.summary, r.name AS regatta_name')
            ->from($this->db->quoteName('#__sailwaveimport_uploads', 'u'))
            ->join('LEFT', $this->db->quoteName('#__sailwaveimport_regattas', 'r') . ' ON r.id = u.regatta_id')
            ->where($this->db->quoteName('u.state') . ' = ' . $this->db->quote(self::WAITING))
            ->order($this->db->quoteName('u.received') . ' ASC');

        return $this->db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * @return list<object> Published regattas of the current season and later, for listing on Post Results.
     *                      One of an earlier season is included while its results have changed recently, so
     *                      that a mistake made when posting it can still be reached and put right.
     */
    public function regattas(): array
    {
        $season = (new ResultsAccess(new UploadStore($this->db), $this->params))->currentSeason();
        $days   = max(
            OnSiteGroups::recentDays($this->params->get('onsite_recent_days', 21)),
            OnSiteGroups::settleDays($this->params->get('onsite_settle_days', 7))
        );
        $since  = Factory::getDate('-' . $days . ' days')->toSql();

        $query = $this->db->getQuery(true)
            ->select('r.*')
            ->select('(SELECT u.id FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'current' LIMIT 1) AS current_id")
            ->select('(SELECT u.id FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'replaced' ORDER BY u.decided DESC, u.id DESC LIMIT 1) AS previous_id")
            ->select('(SELECT u.summary FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'current' LIMIT 1) AS current_summary")
            ->select('(SELECT u.decided FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'current' LIMIT 1) AS current_decided")
            ->select('(SELECT u.id FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'withdrawn' ORDER BY u.decided DESC, u.id DESC LIMIT 1) AS withdrawn_id")
            ->select('(SELECT COUNT(*) FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u') . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state IN ('replaced', 'withdrawn')) AS stored_count")
            ->from($this->db->quoteName('#__sailwaveimport_regattas', 'r'))
            ->where($this->db->quoteName('r.published') . ' = 1')
            ->where('(' . $this->db->quoteName('r.season') . ' >= :season OR EXISTS (SELECT 1 FROM '
                . $this->db->quoteName('#__sailwaveimport_uploads', 'u')
                . " WHERE u.regatta_id = r.id AND u.state IN ('current', 'withdrawn') AND u.source_type <> 'import' AND u.decided >= :since))")
            ->order($this->db->quoteName('r.regatta_date') . ' ASC')
            ->bind(':season', $season, ParameterType::INTEGER)
            ->bind(':since', $since);

        return $this->db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Every published regatta, for choosing where a file goes.
     *
     * @return array<int,list<object>> Keyed by season: the current season and later first, in order,
     *                                 then earlier seasons, newest first.
     */
    public function choices(): array
    {
        $current = (new ResultsAccess(new UploadStore($this->db), $this->params))->currentSeason();
        $query   = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'season', 'kind', 'name', 'regatta_date']))
            ->from($this->db->quoteName('#__sailwaveimport_regattas'))
            ->where($this->db->quoteName('published') . ' = 1')
            ->order($this->db->quoteName('regatta_date') . ' ASC, ' . $this->db->quoteName('id') . ' ASC');

        $seasons = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $r) {
            $seasons[(int) $r->season][] = $r;
        }

        uksort($seasons, static fn (int $a, int $b): int => [$a < $current, $a < $current ? -$a : $a] <=> [$b < $current, $b < $current ? -$b : $b]);

        return $seasons;
    }

    /** @return list<int> Published seasons before the current one, newest first, for the links under On the site. */
    public function earlierSeasons(): array
    {
        $store   = new UploadStore($this->db);
        $current = (new ResultsAccess($store, $this->params))->currentSeason();
        $seasons = array_values(array_filter($store->publishedSeasons(), static fn (int $s): bool => $s < $current));
        rsort($seasons);

        return $seasons;
    }

    /** The live version of a regatta as facts the checks compare with, or null. */
    public function currentFacts(int $regattaId, int $slot = 1): ?object
    {
        $row = (new UploadStore($this->db))->findCurrent($regattaId, $slot);

        if (!$row) {
            return null;
        }

        $summary = $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName('summary'))
                ->from($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $row->id, ParameterType::INTEGER)
        )->loadResult();

        $data = is_string($summary) ? (json_decode($summary, true) ?: []) : [];

        // A version stored without a summary is read from the file itself rather than counted as zero races.
        if (!isset($data['raceCount'])) {
            $bytes = $this->content((int) $row->id);
            $data  = $bytes !== null ? (new SailwaveParser())->parse($bytes)->toArray() : [];
        }

        return (object) [
            'id'         => (int) $row->id,
            'received'   => $row->received,
            'raceCount'  => isset($data['raceCount']) ? (int) $data['raceCount'] : null,
            'status'     => (string) ($data['statusKind'] ?? ''),
            'statusText' => (string) ($data['statusText'] ?? ''),
        ];
    }

    // ------------------------------------------------------------ transitions

    public function assign(int $uploadId, ?int $regattaId): void
    {
        $upload = $this->upload($uploadId);

        if (!$upload || $upload->state !== self::WAITING) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_NOT_WAITING');
        }

        $this->setRegatta($uploadId, $regattaId);
    }

    /**
     * Makes a waiting file the live version. The checks run again here on the stored bytes, so
     * nothing the browser sends can skip them.
     *
     * @throws \DomainException with a language key when the file cannot be published.
     */
    public function publish(int $uploadId, int $userId, ?int $regattaId, bool $acknowledgedWarnings): void
    {
        $upload = $this->upload($uploadId);

        if (!$upload || $upload->state !== self::WAITING) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_NOT_WAITING');
        }

        $regattaId ??= $upload->regatta_id === null ? null : (int) $upload->regatta_id;

        if ($regattaId === null || !(new UploadStore($this->db))->regatta($regattaId)) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_CHOOSE_REGATTA');
        }

        $result = $this->checkStored($uploadId, $regattaId);

        if ($result === null || $result->isRejected()) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_CANNOT_PUBLISH');
        }

        if ($result->has(Finding::WARN) && !$acknowledgedWarnings) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_WARNINGS_NOT_ACKNOWLEDGED');
        }

        $this->goLive($uploadId, $regattaId, (int) $upload->slot, $userId);
    }

    /**
     * Automatic posting, for a file that has just arrived. Does nothing unless the option is on, the file
     * is waiting and already matched to a regatta, and every check is clean: no warning, no hold (fewer
     * races, final turning provisional), no rejection. Anything doubtful is left for a person.
     *
     * The checks run on the stored bytes here, as they do for a person's publish. A file posted this way
     * is recorded with decided_by 0.
     *
     * @return bool True when the file went live.
     */
    public function autoPublish(int $uploadId): bool
    {
        if ((int) $this->params->get('auto_post', 0) !== 1) {
            return false;
        }

        $upload = $this->upload($uploadId);

        if (!$upload || $upload->state !== self::WAITING || $upload->regatta_id === null) {
            return false;
        }

        $regattaId = (int) $upload->regatta_id;
        $regatta   = (new UploadStore($this->db))->regatta($regattaId);
        $result    = $this->checkStored($uploadId, $regattaId);

        // regatta() only returns published regattas, so an unpublished one is never posted to automatically.
        // Standings are only ever posted by a person.
        if (!$regatta || $regatta->kind === 'standings' || $result === null || !$result->isClean()) {
            return false;
        }

        $this->goLive($uploadId, $regattaId, (int) $upload->slot, 0);

        return true;
    }

    private function goLive(int $uploadId, int $regattaId, int $slot, int $userId): void
    {
        $this->db->transactionStart();

        try {
            $this->setRegatta($uploadId, $regattaId);
            $this->moveCurrentToReplaced($regattaId, $slot);
            $this->makeCurrent($uploadId, $userId);
            $this->prune($regattaId, $slot);
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }
    }

    /**
     * Puts a stored version back on the site: an earlier (replaced) version, or one that was taken down.
     * VersionRules says who may put back which one.
     */
    public function restore(int $uploadId, int $userId, bool $canManage): void
    {
        $upload = $this->upload($uploadId);

        if (!$upload || $upload->regatta_id === null || !in_array($upload->state, [self::REPLACED, self::WITHDRAWN], true)) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_NOT_RESTORABLE');
        }

        $regattaId = (int) $upload->regatta_id;
        $slot      = (int) $upload->slot;
        $isLatest  = $this->latestId($regattaId, $slot, (string) $upload->state) === (int) $upload->id;
        $live      = (new UploadStore($this->db))->findCurrent($regattaId, $slot) !== null;
        $refusal   = VersionRules::putBack((string) $upload->state, $isLatest, $live, $canManage);

        if ($refusal !== null) {
            throw new \DomainException($refusal);
        }

        $this->db->transactionStart();

        try {
            $this->moveCurrentToReplaced($regattaId, $slot);
            $this->makeCurrent($uploadId, $userId);
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        Logging::action(sprintf('Put back: upload %d (regatta %d) by user %d', $uploadId, $regattaId, $userId));
    }

    /**
     * Takes the live version off the public page. The file is kept as taken down, so it can be put back,
     * and an identical re-send is treated as already received rather than posted again.
     *
     * @return int The regatta it was taken down from.
     */
    public function takeDown(int $uploadId, int $userId, bool $confirmed): int
    {
        $upload  = $this->upload($uploadId);
        $refusal = $upload ? VersionRules::takeDown((string) $upload->state, $confirmed) : 'COM_SAILWAVEIMPORT_ERROR_NOT_LIVE';

        if ($refusal !== null) {
            throw new \DomainException($refusal);
        }

        $this->setState($uploadId, self::WITHDRAWN, $userId);
        Logging::action(sprintf('Taken down: upload %d (regatta %d) by user %d', $uploadId, (int) $upload->regatta_id, $userId));

        return (int) $upload->regatta_id;
    }

    /**
     * Permanently removes a stored version that is not live, for example a file with personal details or a
     * test upload. Not for routine cleanup: waiting and rejected files already expire.
     *
     * @return object What was deleted (without the file), for the email and the log.
     */
    public function delete(int $uploadId, int $userId, bool $canManage, bool $confirmed): object
    {
        $upload  = $this->upload($uploadId);
        $refusal = $upload ? VersionRules::delete((string) $upload->state, $canManage, $confirmed) : 'COM_SAILWAVEIMPORT_ERROR_NOT_FOUND';

        if ($refusal !== null) {
            throw new \DomainException($refusal);
        }

        // The state is part of the condition, so a file that went live a moment ago is never deleted.
        $this->db->setQuery(
            $this->db->getQuery(true)
                ->delete($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->where($this->db->quoteName('state') . ' <> ' . $this->db->quote(self::CURRENT))
                ->bind(':id', $uploadId, ParameterType::INTEGER)
        )->execute();

        if ((int) $this->db->getAffectedRows() !== 1) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_DELETE_LIVE');
        }

        Logging::action(sprintf('Deleted: upload %d (%s, regatta %s) by user %d', $uploadId, $upload->state, $upload->regatta_id ?? 'none', $userId));

        return $upload;
    }

    /** @return list<object> A regatta's earlier and taken-down versions, newest decision first, without the files. */
    public function storedVersions(int $regattaId, int $slot = 1): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'state', 'source_type', 'source', 'original_name', 'received', 'summary', 'decided']))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('regatta_id') . ' = :regatta')
            ->where($this->db->quoteName('slot') . ' = :slot')
            ->whereIn($this->db->quoteName('state'), [self::REPLACED, self::WITHDRAWN], ParameterType::STRING)
            ->order($this->db->quoteName('decided') . ' DESC, ' . $this->db->quoteName('id') . ' DESC')
            ->bind(':regatta', $regattaId, ParameterType::INTEGER)
            ->bind(':slot', $slot, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObjectList() ?: [];
    }

    /** A person decides a waiting file is not to be posted. It is kept for the retention period. */
    public function discard(int $uploadId, int $userId): void
    {
        $upload = $this->upload($uploadId);

        if (!$upload || $upload->state !== self::WAITING) {
            throw new \DomainException('COM_SAILWAVEIMPORT_ERROR_NOT_WAITING');
        }

        $this->setState($uploadId, self::REJECTED, $userId);
    }

    // ---------------------------------------------------------------- helpers

    private function check(string $bytes, ?int $regattaId): CheckResult
    {
        $regatta = $regattaId !== null ? (new UploadStore($this->db))->regatta($regattaId) : null;
        $current = $regatta ? $this->currentFacts((int) $regatta->id) : null;

        return $this->checks->run($bytes, new CheckOptions(
            maxBytes: max(10, (int) $this->params->get('max_file_kb', 2048)) * 1024,
            regattaName: $regatta?->name,
            matchText: $regatta?->match_text,
            currentRaceCount: $current?->raceCount,
            currentStatusKind: $current?->status ?: null,
            currentStatusText: $current?->statusText ?: null,
            regattaSeason: $regatta ? (int) $regatta->season : null,
            standings: $regatta?->kind === 'standings',
        ));
    }

    /** @return list<array{id:int,season:int,match_text:string}> */
    private function matchCandidates(): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'season', 'match_text']))
            ->from($this->db->quoteName('#__sailwaveimport_regattas'))
            ->where($this->db->quoteName('published') . ' = 1')
            // A file is never matched to standings by itself; a person chooses them.
            ->where($this->db->quoteName('kind') . " = 'regatta'");

        return array_map(
            static fn (object $r) => ['id' => (int) $r->id, 'season' => (int) $r->season, 'match_text' => (string) $r->match_text],
            $this->db->setQuery($query)->loadObjectList() ?: []
        );
    }

    private function setRegatta(int $uploadId, ?int $regattaId): void
    {
        $this->db->setQuery(
            $this->db->getQuery(true)
                ->update($this->db->quoteName('#__sailwaveimport_uploads'))
                ->set($this->db->quoteName('regatta_id') . ' = :regatta')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':regatta', $regattaId, $regattaId === null ? ParameterType::NULL : ParameterType::INTEGER)
                ->bind(':id', $uploadId, ParameterType::INTEGER)
        )->execute();
    }

    private function moveCurrentToReplaced(int $regattaId, int $slot): void
    {
        $this->db->setQuery(
            $this->db->getQuery(true)
                ->update($this->db->quoteName('#__sailwaveimport_uploads'))
                ->set($this->db->quoteName('state') . ' = ' . $this->db->quote(self::REPLACED))
                ->where($this->db->quoteName('regatta_id') . ' = :regatta')
                ->where($this->db->quoteName('slot') . ' = :slot')
                ->where($this->db->quoteName('state') . ' = ' . $this->db->quote(self::CURRENT))
                ->bind(':regatta', $regattaId, ParameterType::INTEGER)
                ->bind(':slot', $slot, ParameterType::INTEGER)
        )->execute();
    }

    private function makeCurrent(int $uploadId, int $userId): void
    {
        $now = Factory::getDate()->toSql();

        $this->db->setQuery(
            $this->db->getQuery(true)
                ->update($this->db->quoteName('#__sailwaveimport_uploads'))
                ->set($this->db->quoteName('state') . ' = ' . $this->db->quote(self::CURRENT))
                ->set($this->db->quoteName('decided_by') . ' = :by')
                ->set($this->db->quoteName('decided') . ' = :now')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':by', $userId, ParameterType::INTEGER)
                ->bind(':now', $now)
                ->bind(':id', $uploadId, ParameterType::INTEGER)
        )->execute();
    }

    /** Records a person's decision on a file: its new state, who decided and when. */
    private function setState(int $uploadId, string $state, int $userId): void
    {
        $now = Factory::getDate()->toSql();

        $this->db->setQuery(
            $this->db->getQuery(true)
                ->update($this->db->quoteName('#__sailwaveimport_uploads'))
                ->set($this->db->quoteName('state') . ' = :state')
                ->set($this->db->quoteName('decided_by') . ' = :by')
                ->set($this->db->quoteName('decided') . ' = :now')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':state', $state)
                ->bind(':by', $userId, ParameterType::INTEGER)
                ->bind(':now', $now)
                ->bind(':id', $uploadId, ParameterType::INTEGER)
        )->execute();
    }

    /** The most recently decided version of a regatta in the given state. */
    private function latestId(int $regattaId, int $slot, string $state): ?int
    {
        $id = $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('regatta_id') . ' = :regatta')
                ->where($this->db->quoteName('slot') . ' = :slot')
                ->where($this->db->quoteName('state') . ' = :state')
                ->order($this->db->quoteName('decided') . ' DESC, ' . $this->db->quoteName('id') . ' DESC')
                ->bind(':regatta', $regattaId, ParameterType::INTEGER)
                ->bind(':slot', $slot, ParameterType::INTEGER)
                ->bind(':state', $state),
            0,
            1
        )->loadResult();

        return $id === null ? null : (int) $id;
    }

    /** @return list<int> Replaced versions of a regatta, most recently replaced first. */
    private function replacedIds(int $regattaId, int $slot): array
    {
        return array_map('intval', $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__sailwaveimport_uploads'))
                ->where($this->db->quoteName('regatta_id') . ' = :regatta')
                ->where($this->db->quoteName('slot') . ' = :slot')
                ->where($this->db->quoteName('state') . ' = ' . $this->db->quote(self::REPLACED))
                ->order($this->db->quoteName('decided') . ' DESC, ' . $this->db->quoteName('id') . ' DESC')
                ->bind(':regatta', $regattaId, ParameterType::INTEGER)
                ->bind(':slot', $slot, ParameterType::INTEGER)
        )->loadColumn());
    }

    private function prune(int $regattaId, int $slot): void
    {
        $drop = VersionPruner::idsToDelete($this->replacedIds($regattaId, $slot), max(1, (int) $this->params->get('versions_keep', 5)));

        if ($drop === []) {
            return;
        }

        $this->db->setQuery(
            $this->db->getQuery(true)
                ->delete($this->db->quoteName('#__sailwaveimport_uploads'))
                ->whereIn($this->db->quoteName('id'), $drop)
        )->execute();
    }

    /** @return list<string> */
    private function columns(): array
    {
        return ['id', 'regatta_id', 'slot', 'state', 'source_type', 'source', 'original_name', 'received', 'sha256', 'size', 'charset', 'template_kind', 'summary', 'warnings', 'decided_by', 'decided', 'content'];
    }

    private function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
