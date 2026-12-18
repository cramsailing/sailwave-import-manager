<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Applies the season rule using the component options. */
final class ResultsAccess
{
    private ?int $current = null;

    public function __construct(private readonly UploadStore $store, private readonly Registry $params)
    {
    }

    public function currentSeason(): int
    {
        return $this->current ??= SeasonPolicy::currentSeason(
            (int) $this->params->get('current_season', 0),
            // Only regattas: adding a season's standings must not start the next season.
            $this->store->publishedSeasons(true),
            (int) date('Y')
        );
    }

    /** Search is for signed-in people only, whatever the option says. */
    public function canSearch(User $user): bool
    {
        return !$user->guest
            && in_array((int) $this->params->get('search_access', 2), array_map('intval', $user->getAuthorisedViewLevels()), true);
    }

    /** @return list<int> Published seasons this visitor may see; a season still being prepared is left out. */
    public function viewableSeasons(User $user): array
    {
        return array_values(array_filter(
            $this->store->publishedSeasons(),
            fn (int $year): bool => $year <= $this->currentSeason() && $this->canView($year, $user)
        ));
    }

    public function canView(int $season, User $user): bool
    {
        return SeasonPolicy::canView(
            $season,
            $this->currentSeason(),
            (int) $this->params->get('earlier_access', 2),
            array_map('intval', $user->getAuthorisedViewLevels())
        );
    }
}
