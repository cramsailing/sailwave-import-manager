<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Table;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class RegattaTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__sailwaveimport_regattas', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        try {
            parent::check();
        } catch (\Exception $e) {
            $this->setError($e->getMessage());

            return false;
        }

        $this->name       = trim((string) $this->name);
        $this->match_text = trim((string) $this->match_text);

        $this->kind = $this->kind === 'standings' ? 'standings' : 'regatta';

        if ($this->kind === 'standings') {
            $this->match_text = '';
        }

        if ($this->name === '') {
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_NAME_REQUIRED'));

            return false;
        }

        if (empty($this->regatta_date) || $this->regatta_date === '0000-00-00') {
            $this->regatta_date = null;
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_DATE_REQUIRED'));

            return false;
        }

        if (empty($this->season)) {
            $this->season = (int) substr((string) $this->regatta_date, 0, 4);
        }

        $this->season = (int) $this->season;

        if ($this->season < 1990 || $this->season > 2200) {
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_SEASON_RANGE'));

            return false;
        }

        $this->alias = ApplicationHelper::stringURLSafe(trim((string) $this->alias) !== '' ? (string) $this->alias : $this->name);

        if ($this->alias === '') {
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_ALIAS_REQUIRED'));

            return false;
        }

        $db    = $this->getDbo();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__sailwaveimport_regattas'))
            ->where($db->quoteName('season') . ' = :season')
            ->where($db->quoteName('alias') . ' = :alias')
            ->bind(':season', $this->season, \Joomla\Database\ParameterType::INTEGER)
            ->bind(':alias', $this->alias);
        $existing = (int) $db->setQuery($query)->loadResult();

        if ($existing && $existing !== (int) $this->id) {
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_ALIAS_EXISTS'));

            return false;
        }

        if ($this->id && $this->addressIsLocked()) {
            $this->setError(Text::_('COM_SAILWAVEIMPORT_ERROR_ADDRESS_LOCKED'));

            return false;
        }

        $now = Factory::getDate()->toSql();

        if (!$this->id) {
            $this->created    = $now;
            $this->created_by = (int) Factory::getApplication()->getIdentity()->id;
        }

        $this->modified = $now;

        return true;
    }

    /**
     * Once files have been posted, the season and address word are fixed, so links never break, and so is the type.
     */
    private function addressIsLocked(): bool
    {
        $db  = $this->getDbo();
        $id  = (int) $this->id;
        $old = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('season'), $db->quoteName('alias'), $db->quoteName('kind')])
                ->from($db->quoteName('#__sailwaveimport_regattas'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER)
        )->loadObject();

        if (!$old || ((int) $old->season === $this->season && $old->alias === $this->alias && $old->kind === $this->kind)) {
            return false;
        }

        $uploads = $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__sailwaveimport_uploads'))
                ->where($db->quoteName('regatta_id') . ' = :id')
                ->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER)
        )->loadResult();

        return (int) $uploads > 0;
    }
}
