<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Plugin\Task\SailwaveImport\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status as TaskStatus;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\PickupFactory;

\defined('_JEXEC') or die;

final class SailwaveImport extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    protected $autoloadLanguage = true;

    protected const TASKS_MAP = [
        'sailwaveimport.pickup' => [
            'langConstPrefix' => 'PLG_TASK_SAILWAVEIMPORT_PICKUP',
            'method'          => 'pickup',
        ],
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList' => 'advertiseRoutines',
            'onExecuteTask'     => 'standardRoutineHandler',
        ];
    }

    /**
     * Runs one pickup. Trouble with the inbox is a failed run so it shows in the task list. A run that finds
     * another one going (a person pressed Check for new files now) ends at once and counts as fine.
     */
    protected function pickup(ExecuteTaskEvent $event): int
    {
        $report = PickupFactory::create()->run();

        $this->logTask(json_encode($report), 'info');

        return $report['problem'] !== null || $report['errors'] > 0 ? TaskStatus::KNOWN_ROUTINE_FAILURE : TaskStatus::OK;
    }
}
