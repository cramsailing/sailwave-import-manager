<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class RegattaController extends FormController
{
    protected $text_prefix = 'COM_SAILWAVEIMPORT_REGATTA';

    protected $view_list = 'regattas';

    private function canManage(): bool
    {
        return $this->app->getIdentity()->authorise('sailwaveimport.manage', 'com_sailwaveimport');
    }

    protected function allowAdd($data = [])
    {
        return $this->canManage();
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        return $this->canManage();
    }
}
