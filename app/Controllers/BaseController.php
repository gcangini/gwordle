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
            if (empty($this->session->get("monthsList")))
                $this->session->set("monthsList", $this->monthList());
        }
    }

    protected function monthList()
    {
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

    // IA 
    protected static function calcolaColori(string $candidata, string $tentativo): string
    {
        //$candidata = strtoupper($candidata);
        //$tentativo = strtoupper($tentativo);

        $risultato = '00000';
        $conteggio = [];

        // 1° passaggio: assegna i verdi ('2') e conta le lettere rimanenti nella candidata
        for ($i = 0; $i < 5; $i++) {
            if ($candidata[$i] === $tentativo[$i]) {
                $risultato[$i] = '2';
            } else {
                $lettera = $candidata[$i];
                $conteggio[$lettera] = ($conteggio[$lettera] ?? 0) + 1;
            }
        }

        // 2° passaggio: assegna i gialli ('1') consumando le lettere ancora disponibili
        for ($i = 0; $i < 5; $i++) {
            if ($risultato[$i] === '2') {
                continue;
            }

            $lettera = $tentativo[$i];
            if (($conteggio[$lettera] ?? 0) > 0) {
                $risultato[$i] = '1';
                $conteggio[$lettera]--;
            }
        }

        return $risultato;
    }

    protected static function filtraParoleHelper(array $dizionario, array $pWords, array $tryColors): array
    {
        $candidate = $dizionario;

        foreach ($pWords as $idx => $tentativo) {
            $feedbackUtente = (string) $tryColors[$idx];

            $candidate = array_filter(
                $candidate,
                fn(array $item): bool => self::calcolaColori($item['word'], $tentativo) === $feedbackUtente
            );

            // Se la lista è già vuota, inutile valutare i tentativi successivi
            if ($candidate === []) {
                break;
            }
        }

        return array_values($candidate);
    }
}
