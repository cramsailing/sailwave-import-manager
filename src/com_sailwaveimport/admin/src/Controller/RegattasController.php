<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class RegattasController extends AdminController
{
    protected $text_prefix = 'COM_SAILWAVEIMPORT_REGATTAS';

    public function getModel($name = 'Regatta', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
