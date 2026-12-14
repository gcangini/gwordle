<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use App\Models\WordsModel;
use App\Models\UserModel;
use App\Models\ChampionshipModel;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    protected $session;
    protected array $data = [];

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        cache()->remember('words', 43200, function () { // ricorda i dati per 12 ore (43200 secondi)
            $words_model = model(WordsModel::class);
            return $words_model->orderBy('word ASC')->findAll();
        });

        $this->session = service('session');
        $this->data['login'] = $this->session->get("LoggedUser");
        if (empty($this->data['login'])) {
            $user_model = model(UserModel::class);
            $this->data['loginURL'] = $user_model->getLoginURL();
        } else {
            $this->data['monthsList'] = $this->monthList();
        }
    }

    protected function monthList()
    {
/*
        $tz = new \DateTimeZone('Europe/Rome');
        
        // Data ancora di Wordle (#0 = 19 giugno 2021 -> #1991 = 1 dicembre 2026)
        $wordleEpoch = new \DateTimeImmutable('2021-06-19', $tz); // inizio di Wordle
        $startMonth = new \DateTimeImmutable('2022-11-01', $tz); // primo mese di privateWordle
        $current = new \DateTimeImmutable('first day of this month midnight', $tz);

        $monthsList  = [];

        while ($current >= $startMonth) {
            $ym      = $current->format('Y-m');
            $year    = $current->format('Y');
            $month   = $current->format('F');
            $label   = $month . ' ' . $year;

            // Calcolo automatico intervallo numeri Wordle del mese
            $firstDay = $current;
            $lastDay  = $current->modify('last day of this month');
            $numStart = (int) $wordleEpoch->diff($firstDay)->days;
            $numEnd   = (int) $wordleEpoch->diff($lastDay)->days;

            $monthsList[] = [
                'ym'    => $ym,
                'year'  => $year,
                'label' => $label,
                'range' => "#{$numStart} – #{$numEnd}",
            ];

            $current = $current->modify('-1 month');
        }
*/
        $championship_model = model(ChampionshipModel::class);
        $championships_all = $championship_model->orderBy('ym DESC')->findAll();
        $monthsList = [];
        foreach ($championships_all as $championship) {
            $monthsList[] = [
                'ym'    => $championship['ym'],
                'year'  => substr($championship['ym'], 0, 4),
                //'label' => date('F Y', strtotime($championship['ym'] . '-01')),
                'label' => \DateTimeImmutable::createFromFormat('!Y-m', $championship['ym'])->format('F Y'),
                'range' => "#{$championship['start_id']} – #{$championship['end_id']}",
            ];
        }

        return $monthsList;
    }
}
