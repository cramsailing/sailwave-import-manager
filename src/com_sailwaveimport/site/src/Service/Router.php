<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Gives every regatta a fixed address: <menu item>/<season>/<address word>.
 */
class Router extends RouterView
{
    private DatabaseInterface $db;

    public function __construct(SiteApplication $app, AbstractMenu $menu, $categoryFactory, DatabaseInterface $db)
    {
        $this->db = $db;

        $results = new RouterViewConfiguration('results');
        $this->registerView($results);

        $season = new RouterViewConfiguration('season');
        $season->setKey('season')->setParent($results);
        $this->registerView($season);

        $regatta = new RouterViewConfiguration('regatta');
        $regatta->setKey('id')->setParent($season, 'season');
        $this->registerView($regatta);

        $post = new RouterViewConfiguration('post');
        $this->registerView($post);

        $review = new RouterViewConfiguration('review');
        $review->setKey('id')->setParent($post);
        $this->registerView($review);

        $this->registerView(new RouterViewConfiguration('upload'));
        $this->registerView(new RouterViewConfiguration('search'));

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    public function getSeasonSegment($id, $query)
    {
        return [(int) $id => (string) (int) $id];
    }

    public function getSeasonId($segment, $query)
    {
        return ctype_digit((string) $segment) ? (int) $segment : false;
    }

    public function getReviewSegment($id, $query)
    {
        return [(int) $id => (string) (int) $id];
    }

    public function getReviewId($segment, $query)
    {
        return ctype_digit((string) $segment) ? (int) $segment : false;
    }

    public function getRegattaSegment($id, $query)
    {
        $id    = (int) $id;
        $alias = $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName('alias'))
                ->from($this->db->quoteName('#__sailwaveimport_regattas'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        return $alias ? [$id => $alias] : [];
    }

    public function getRegattaId($segment, $query)
    {
        $season = (int) ($query['season'] ?? 0);
        $alias  = (string) $segment;

        $id = $this->db->setQuery(
            $this->db->getQuery(true)
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__sailwaveimport_regattas'))
                ->where($this->db->quoteName('season') . ' = :season')
                ->where($this->db->quoteName('alias') . ' = :alias')
                ->bind(':season', $season, ParameterType::INTEGER)
                ->bind(':alias', $alias)
        )->loadResult();

        return $id ? (int) $id : false;
    }
}
