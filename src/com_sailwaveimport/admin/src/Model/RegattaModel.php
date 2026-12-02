<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class RegattaModel extends AdminModel
{
    protected $text_prefix = 'COM_SAILWAVEIMPORT';

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_sailwaveimport.regatta', 'regatta', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_sailwaveimport.edit.regatta.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    protected function canManage(): bool
    {
        return $this->getCurrentUser()->authorise('sailwaveimport.manage', 'com_sailwaveimport');
    }

    protected function canEditState($record)
    {
        return $this->canManage();
    }

    /** Only trashed regattas that never received a file can be deleted. */
    protected function canDelete($record)
    {
        if (empty($record->id) || (int) $record->published !== -2 || !$this->canManage()) {
            return false;
        }

        $db  = $this->getDatabase();
        $id  = (int) $record->id;
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__sailwaveimport_uploads'))
            ->where($db->quoteName('regatta_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() === 0;
    }
}
