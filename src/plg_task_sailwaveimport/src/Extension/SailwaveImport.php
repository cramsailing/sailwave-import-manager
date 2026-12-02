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

    /** Placeholder until step 5: the pickup service is not built yet. */
    protected function pickup(ExecuteTaskEvent $event): int
    {
        return TaskStatus::OK;
    }
}
