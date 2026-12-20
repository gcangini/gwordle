<?php

namespace App\Controllers;

class Helper extends BaseController
{
    protected $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";

    // read data from POST form
    private function getData()
    {
        $green_letters = "     ";
        $i = 1;
        $this->data['p_words'] = array();
        $this->data['try_colors'] = array();
        for ($i = 1; $i < 7; $i++) { // check up to 6 words
            $w = request()->getPost('w' . $i);
            if (!isset($w)) { // exit from the cycle
                break;
            }
            $w = strtoupper($w);
            // check again that word is correct
            if ((null === request()->getPost('del' . $i)) &&  // not marked for deletion
                (strlen($w) == 5) &&                        // 5 chars
                (strspn($w, $this->alphabet) == 5) &&        // all literals
                (!in_array($w, $this->data['p_words']))      // not already present
            ) {
                $color = request()->getPost('c' . $i);
                for ($j = 0; $j < 5; $j++) {
                    if ($color[$j] == '2') {
                        if ($green_letters[$j] != ' ' &&  $green_letters[$j] != $w[$j]) { // mismatch !! (should not happen)
                            // error
                        } else {
                            $green_letters[$j] = $w[$j];
                        }
                    }
                    if ($w[$j] == $green_letters[$j]) {
                        $color[$j] = '2';
                    }
                }
                $this->data['p_words'][] = $w;
                $this->data['try_colors'][] = $color;
            }
        }

        // add new word ?
        $add = request()->getPost('add');
        $new = request()->getPost('new');
        if ($new) $new = strtoupper($new);
        if (
            $add && $new &&                             // request to add new word
            (count($this->data['p_words']) < 6) &&        // space available
            (strlen($new) == 5) &&                      // 5 chars
            (strspn($new, $this->alphabet) == 5) &&      // all literals
            (!in_array($new, $this->data['p_words']))    // not already present
        ) {
            $this->data['p_words'][] = $new;
            $color = "00000";
            for ($j = 0; $j < 5; $j++) {
                if ($new[$j] == $green_letters[$j]) {
                    $color[$j] = '2';
                }
            }
            $this->data['try_colors'][] = $color;
        }

        // get result ?
        if (request()->getPost('search')) {
            $this->data['search'] = true;
        } else {
            $this->data['search'] = false;
        }
    }

    // IA 
    private function calcolaColori(string $candidata, string $tentativo): string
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

    private function filtraParoleHelper(array $dizionario, array $pWords, array $tryColors): array
    {
        $candidate = $dizionario;

        foreach ($pWords as $idx => $tentativo) {
            $feedbackUtente = (string) $tryColors[$idx];

            $candidate = array_filter(
                $candidate,
                fn(array $item): bool => $this->calcolaColori($item['word'], $tentativo) === $feedbackUtente
            );

            // Se la lista è già vuota, inutile valutare i tentativi successivi
            if ($candidate === []) {
                break;
            }
        }

        return array_values($candidate);
    }

    public function postIndex()
    {
        $this->getData();
        if ($this->data['search']) {
            /*
            $pattern = $this->createPattern();
            $this->data['res'] = array();
            foreach (cache('words') as $w) {
                if ($this->match($w['word'], $pattern)) {
                    $this->data['res'][] = $w;
                }
            }
                */
            $this->data['res'] = $this->filtraParoleHelper(cache('words'), $this->data['p_words'], $this->data['try_colors']);
        }
        $this->data['view'] = 'helper';
        return view('index', $this->data);
    }
}
