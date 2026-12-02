<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Rule;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\InboxPath;

\defined('_JEXEC') or die;

/** Form rule behind validate="inboxpath" in the options screen. */
final class InboxpathRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $problem = InboxPath::problem((string) $value, JPATH_ROOT);

        if ($problem === null) {
            return true;
        }

        return new \UnexpectedValueException(Text::_($problem));
    }
}
