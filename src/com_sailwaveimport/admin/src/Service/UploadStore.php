<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Reads regattas and stored uploads for the public pages. */
final class UploadStore
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function regatta(int $id): ?object
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__sailwaveimport_regattas'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('published') . ' = 1')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    public function regattaByAlias(int $season, string $alias): ?object
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__sailwaveimport_regattas'))
            ->where($this->db->quoteName('season') . ' = :season')
            ->where($this->db->quoteName('alias') . ' = :alias')
            ->where($this->db->quoteName('published') . ' = 1')
            ->bind(':season', $season, ParameterType::INTEGER)
            ->bind(':alias', $alias);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    /**
     * @param bool $regattasOnly Leave out seasons that have standings and no regatta.
     *
     * @return list<int>
     */
    public function publishedSeasons(bool $regattasOnly = false): array
    {
        $query = $this->db->getQuery(true)
            ->select('DISTINCT ' . $this->db->quoteName('season'))
            ->from($this->db->quoteName('#__sailwaveimport_regattas'))
            ->where($this->db->quoteName('published') . ' = 1');

        if ($regattasOnly) {
            $query->where($this->db->quoteName('kind') . " = 'regatta'");
        }

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
    }

    /** @return list<object> Entries of a season (regattas and standings), with whether anything is posted. */
    public function regattasForSeason(int $season): array
    {
        $query = $this->db->getQuery(true)
            ->select('r.*')
            ->select('(SELECT COUNT(*) FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u')
                . " WHERE u.regatta_id = r.id AND u.state = 'current') AS has_results")
            ->select('(SELECT u.summary FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u')
                . " WHERE u.regatta_id = r.id AND u.slot = 1 AND u.state = 'current' ORDER BY u.id DESC LIMIT 1) AS current_summary")
            ->from($this->db->quoteName('#__sailwaveimport_regattas', 'r'))
            ->where($this->db->quoteName('r.season') . ' = :season')
            ->where($this->db->quoteName('r.published') . ' = 1')
            ->order($this->db->quoteName('r.regatta_date') . ' ASC')
            ->bind(':season', $season, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObjectList() ?: [];
    }

    /** The live version of a regatta's page, without the file itself. */
    public function findCurrent(int $regattaId, int $slot = 1): ?object
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'sha256', 'charset', 'template_kind', 'received', 'size', 'summary', 'decided']))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('regatta_id') . ' = :regatta')
            ->where($this->db->quoteName('slot') . ' = :slot')
            ->where($this->db->quoteName('state') . " = 'current'")
            ->order($this->db->quoteName('id') . ' DESC')
            ->bind(':regatta', $regattaId, ParameterType::INTEGER)
            ->bind(':slot', $slot, ParameterType::INTEGER);

        return $this->db->setQuery($query, 0, 1)->loadObject() ?: null;
    }

    /** A file a poster may preview: waiting, live, replaced or taken down. Rejected files are never served. */
    public function uploadForPreview(int $uploadId): ?object
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'sha256', 'charset', 'template_kind', 'received', 'size']))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->whereIn($this->db->quoteName('state'), VersionRules::PREVIEW_STATES, ParameterType::STRING)
            ->bind(':id', $uploadId, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    public function content(int $uploadId): ?string
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('content'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $uploadId, ParameterType::INTEGER);

        $content = $this->db->setQuery($query)->loadResult();

        return $content === null ? null : (string) $content;
    }
}
