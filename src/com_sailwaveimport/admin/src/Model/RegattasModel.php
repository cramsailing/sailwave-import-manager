<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Model;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class RegattasModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id', 'name', 'a.name', 'season', 'a.season', 'kind',
                'regatta_date', 'a.regatta_date', 'published', 'a.published',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.regatta_date', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.season');
        $id .= ':' . $this->getState('filter.kind');
        $id .= ':' . $this->getState('filter.published');

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->select('(SELECT COUNT(*) FROM ' . $db->quoteName('#__sailwaveimport_uploads', 'u')
                . ' WHERE u.regatta_id = a.id) AS upload_count')
            ->from($db->quoteName('#__sailwaveimport_regattas', 'a'));

        $published = (string) $this->getState('filter.published');

        if ($published === '*') {
            // Everything, including trashed.
        } elseif (is_numeric($published)) {
            $published = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :published')
                ->bind(':published', $published, ParameterType::INTEGER);
        } else {
            $query->whereIn($db->quoteName('a.published'), [0, 1]);
        }

        $season = (int) $this->getState('filter.season');

        if ($season > 0) {
            $query->where($db->quoteName('a.season') . ' = :season')
                ->bind(':season', $season, ParameterType::INTEGER);
        }

        $kind = (string) $this->getState('filter.kind');

        if ($kind === 'regatta' || $kind === 'standings') {
            $query->where($db->quoteName('a.kind') . ' = :kind')
                ->bind(':kind', $kind);
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where('(' . $db->quoteName('a.name') . ' LIKE :s1 OR ' . $db->quoteName('a.alias') . ' LIKE :s2)')
                ->bind(':s1', $like)
                ->bind(':s2', $like);
        }

        $ordering  = $this->getState('list.ordering', 'a.regatta_date');
        $direction = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($db->escape($ordering) . ' ' . $direction);

        return $query;
    }
}
