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
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SearchText;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\StandingsCsv;

\defined('_JEXEC') or die;

/** Searches published regattas by name and by the text of their live results. */
final class SearchStore
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Gives text to live files stored before search existed, a limited number at a time.
     *
     * @return bool False while some are still waiting.
     */
    public function index(int $limit = 200): bool
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('state') . " = 'current'")
            ->where($this->db->quoteName('search_text') . ' IS NULL')
            ->order($this->db->quoteName('id'));
        $ids     = array_map('intval', $this->db->setQuery($query, 0, $limit + 1)->loadColumn());
        $uploads = new UploadStore($this->db);

        foreach (array_slice($ids, 0, $limit) as $id) {
            $bytes = (string) $uploads->content($id);
            $csv   = $uploads->uploadForPreview($id)?->template_kind === StandingsCsv::KIND;
            $text  = $csv ? StandingsCsv::searchText($bytes) : SearchText::extract($bytes);
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__sailwaveimport_uploads'))
                ->set($this->db->quoteName('search_text') . ' = :text')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':text', $text)
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
        }

        return count($ids) <= $limit;
    }

    /**
     * @param list<string> $words   All must match, each in the name or in the live results.
     * @param list<int>    $seasons The seasons this visitor may see.
     *
     * @return array{total:int, rows:list<object>} Newest first; each row has `lines`, the matching lines.
     */
    public function search(array $words, array $seasons, int $offset, int $limit): array
    {
        if ($words === [] || $seasons === []) {
            return ['total' => 0, 'rows' => []];
        }

        $query = $this->db->getQuery(true)
            ->from($this->db->quoteName('#__sailwaveimport_regattas', 'r'))
            ->where($this->db->quoteName('r.published') . ' = 1')
            ->whereIn($this->db->quoteName('r.season'), $seasons);
        $patterns = array_map([SearchTerms::class, 'like'], $words);

        foreach (array_keys($patterns) as $i) {
            $query->where('(' . $this->db->quoteName('r.name') . ' LIKE :name' . $i
                . ' OR EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__sailwaveimport_uploads', 'u' . $i)
                . ' WHERE u' . $i . '.regatta_id = r.id AND u' . $i . ".state = 'current' AND u" . $i . '.search_text LIKE :text' . $i . '))')
                ->bind(':name' . $i, $patterns[$i])
                ->bind(':text' . $i, $patterns[$i]);
        }

        $total = (int) $this->db->setQuery($query->select('COUNT(*)'))->loadResult();

        $query->clear('select')
            ->select($this->db->quoteName(['r.id', 'r.season', 'r.name', 'r.regatta_date']))
            ->order($this->db->quoteName('r.regatta_date') . ' DESC')
            ->order($this->db->quoteName('r.id') . ' DESC');
        $rows = $this->db->setQuery($query, $offset, $limit)->loadObjectList() ?: [];

        foreach ($rows as $row) {
            $row->lines = SearchTerms::matchingLines($this->liveText((int) $row->id), $words);
        }

        return ['total' => $total, 'rows' => $rows];
    }

    private function liveText(int $regattaId): string
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('search_text'))
            ->from($this->db->quoteName('#__sailwaveimport_uploads'))
            ->where($this->db->quoteName('regatta_id') . ' = :regatta')
            ->where($this->db->quoteName('state') . " = 'current'")
            ->order($this->db->quoteName('slot'))
            ->bind(':regatta', $regattaId, ParameterType::INTEGER);

        return implode("\n", array_filter($this->db->setQuery($query)->loadColumn()));
    }
}
