<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;

/**
 * After a first install: switch the pickup plugin on and add one scheduled task for it, so the inbox is
 * looked at every five minutes without anyone having to set it up. A task already there is left alone,
 * and so is a plugin someone has switched off on purpose (only a fresh install enables it).
 */
return new class () implements InstallerScriptInterface {
    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type !== 'install') {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $db->setQuery(
            $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('task'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('sailwaveimport'))
        )->execute();

        $db->setQuery(
            $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__scheduler_tasks'))->where($db->quoteName('type') . ' = ' . $db->quote('sailwaveimport.pickup'))
        );

        if ((int) $db->loadResult() === 0) {
            $now = Factory::getDate()->toSql();
            $row = (object) [
                'asset_id'        => 0,
                'title'           => 'Sailwave inbox pickup',
                'type'            => 'sailwaveimport.pickup',
                'execution_rules' => json_encode(['rule-type' => 'interval-minutes', 'interval-minutes' => 5, 'exec-day' => '01', 'exec-time' => '12:00']),
                'cron_rules'      => json_encode(['type' => 'interval', 'exp' => 'PT5M']),
                'state'           => 1,
                'next_execution'  => $now,
                'priority'        => 0,
                'ordering'        => 0,
                'cli_exclusive'   => 0,
                'params'          => '{}',
                'created'         => $now,
                'created_by'      => 0,
            ];
            $db->insertObject('#__scheduler_tasks', $row);
        }

        return true;
    }
};
