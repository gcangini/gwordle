<?php

namespace App\Controllers;

use App\Models\WordsModel;
use App\Models\UserModel;

class Home extends BaseController
{

    protected $activeLabel = 'November 2026';

    protected function monthList()
    {
        // Mese selezionato (es. passato dal controller o da ?month=YYYY-MM, default Novembre 2026)
        $selectedYm = $selectedYm ?? ($this->request->getGet('month') ?? '2026-11');

        // Data ancora di Wordle (#0 = 19 giugno 2021 -> #1991 = 1 dicembre 2026)
        $wordleEpoch = new \DateTimeImmutable('2021-06-19');

        $startMonth = new \DateTimeImmutable('2022-11-01');
        $current    = new \DateTimeImmutable('2026-11-01');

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

            if ($ym === $selectedYm) {
                $thisactiveLabel = $label;
            }

            $monthsList[] = [
                'ym'    => $ym,
                'year'  => $year,
                'label' => $label,
                'range' => "#{$numStart} – #{$numEnd}",
            ];

            $current = $current->modify('-1 month');
        }
        return $monthsList;
    }

    public function getIndex($view = 'game')
    {
        $words_model = model(WordsModel::class);
        $data['words'] = $words_model->orderBy('word ASC')->findAll();

        $user_model = model(UserModel::class);
        $data['login'] = session()->get("LoggedUser");
        if (empty($data['login'])) {
            $data['loginURL'] = $user_model->getLoginURL();
        } else {
            $data['monthsList'] = $this->monthList();
            $data['activeLabel'] = $this->activeLabel;
        }

        if ($view == 'offline') {
            return view('offline', $data);
        }
        $data['view'] = $view;

        return view('index', $data);
    }
}
