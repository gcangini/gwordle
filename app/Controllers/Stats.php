<?php

namespace App\Controllers;

use App\Libraries\StatsService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoint AJAX per la vista Statistics & Medal Table.
 *
 * Posizione suggerita: app/Controllers/Stats.php
 * Rotta in app/Config/Routes.php:
 *   $routes->get('stats/data/(:segment)', 'Stats::data/$1');
 */
class Stats extends BaseController
{
    private const CACHE_TTL = 300; // 5 minuti

    public function getData(string $period = 'all'): ResponseInterface
    {
        // Stessa protezione della vista ranking: consenti solo agli utenti autenticati
        if (! session()->has('LoggedUser')) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON(['error' => 'Unauthorized']);
        }

        // Validazione parametro periodo ('all' oppure 'YYYY')
        if ($period !== 'all' && preg_match('/^\d{4}$/', $period) !== 1) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['error' => 'Invalid period parameter']);
        }

        $cacheKey = 'stats_data_' . $period;
        $cache    = cache();
        $payload  = $cache->get($cacheKey);

        if ($payload === null) {
            $service = new StatsService();
            $payload = $service->getStatsPayload($period);
            $cache->save($cacheKey, $payload, self::CACHE_TTL);
        }

        return $this->response->setJSON($payload);
    }
}
