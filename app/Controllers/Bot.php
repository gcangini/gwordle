<?php

namespace App\Controllers;

class Bot extends BaseController
{
    protected $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    protected $char_values;

    /**
     * IA
     * Step 1: calcola probabilità di occorrenza (globale per parola + posizionale)
     * a partire dalle parole già uscite.
     *
     * @param string[] $pastWords Parole di 5 lettere (es. da games.word)
     */
    private function calcolaProbabilitaLettere(array $pastWords): array
    {
        $total = count($pastWords);
        if ($total === 0) {
            return ['letter' => [], 'pos' => array_fill(0, 5, [])];
        }

        $docCounts = [];                   // in quante parole compare la lettera (almeno una volta)
        $posCounts = array_fill(0, 5, []); // quante volte la lettera è in posizione i

        foreach ($pastWords as $word) {
            $seen = [];
            for ($i = 0; $i < 5; $i++) {
                $ch = $word[$i];
                $posCounts[$i][$ch] = ($posCounts[$i][$ch] ?? 0) + 1;

                if (!isset($seen[$ch])) {
                    $seen[$ch] = true;
                    $docCounts[$ch] = ($docCounts[$ch] ?? 0) + 1;
                }
            }
        }

        // Normalizza in probabilità [0..1]
        $letterProb = [];
        foreach ($docCounts as $ch => $cnt) {
            $letterProb[$ch] = $cnt / $total;
        }

        $posProb = array_fill(0, 5, []);
        for ($i = 0; $i < 5; $i++) {
            foreach ($posCounts[$i] as $ch => $cnt) {
                $posProb[$i][$ch] = $cnt / $total;
            }
        }

        return [
            'letter' => $letterProb,
            'pos'    => $posProb,
        ];
    }

    /**
     * Step 2 e 3: assegna uno score a ogni parola del dizionario e ordina decrescente.
     *
     * @param string[] $dictionary Tutte le parole ammesse (5 lettere)
     * @param array    $probs      Output di calcolaProbabilitaLettere()
     * @param float    $posWeight  Peso della frequenza posizionale rispetto a quella globale
     */
    private function ordinaDizionario(array $dictionary, array $probs, float $posWeight = 0.5): array
    {
        $letterProb = $probs['letter'];
        $posProb    = $probs['pos'];
        $ranked     = [];

        foreach ($dictionary as $word) {
            $score = 0.0;
            $seen  = [];

            for ($i = 0; $i < 5; $i++) {
                $ch = $word[$i];

                // Probabilità presenza lettera (contata una sola volta per evitare bias sulle doppie)
                if (!isset($seen[$ch])) {
                    $seen[$ch] = true;
                    $score += $letterProb[$ch] ?? 0.0;
                }

                // Bonus se la lettera è frequente esattamente in questa posizione
                $score += ($posProb[$i][$ch] ?? 0.0) * $posWeight;
            }

            $ranked[] = [
                'word'  => $word,
                'score' => $score,
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score']; // decrescente
            }
            return $a['word'] <=> $b['word']; // deterministico a parità di score
        });

        return $ranked;
    }

    /**
     * Step 4: esegue una partita simulata contro una parola target usando la lista ordinata.
     */
    public function simulaPartitaBot(string $target, array $candidates, int $maxTries = 6)
    {
        if (!in_array($target, array_column($candidates, 'word'), true)) { // soluzione assente nel dizionario
            return null;
        }

        $history    = [];
        for ($step = 1; $step <= $maxTries; $step++) {
            if (empty($candidates)) {
                break; // soluzione non trovata in $maxTries
            }

            // Prende sempre la parola con punteggio più alto ancora valida
            $guess    = $candidates[0]['word'];
            $feedback = self::calcolaColori($target, $guess);

            $history[] = [
                'step'       => $step,
                'word'       => $guess,
                'feedback'   => $feedback,
                'remaining'  => count($candidates),
            ];

            if ($feedback === '22222') {
                return [
                    'solved'  => true,
                    'tries'   => $step,
                    'history' => $history,
                ];
            }

            // Filtra mantenendo l'ordinamento per punteggio già calcolato
            $candidates = array_values(array_filter(
                $candidates,
                static fn(array $item): bool => self::calcolaColori($item['word'], $guess) === $feedback
            ));
        }

        return [
            'solved'  => false,
            'tries'   => null, // compatibile con scores.tries = NULL ('X')
            'history' => $history,
        ];
    }

    // play Wordle trying to guess word $sol
    private function playWordleNew($sol)
    {
        $words = cache('words');
        $past_words = array_filter($words, fn($item) => $item['wordle'] !== null);
        $list_words = array_filter($words, fn($item) => ($item['wordle'] === null && $item['ext'] == 0));
        $ext_words = array_filter($words, fn($item) => ($item['wordle'] === null && $item['ext'] == 1));
        $probs  = $this->calcolaProbabilitaLettere(array_column($past_words, 'word'));

        // prima la lista ufficiale ordinata
        $ranked = $this->ordinaDizionario(array_column($list_words, 'word'), $probs, posWeight: 0.5);

        $cutoff = (new \DateTimeImmutable('today -3 years', new \DateTimeZone('Europe/Rome')))->format('Y-m-d');
        // 1. Conta quante volte è uscita ciascuna parola (su tutto lo storico)
        $counts = [];
        foreach ($past_words as $row) {
            $w = $row['word'];
            $counts[$w] = ($counts[$w] ?? 0) + 1;
        }
        // 2. Tieni solo quelle uscite 1 volta sola e prima di 2 anni fa
        $past_words_filter1 = array_values(array_filter(
            $past_words,
            static function (array $row) use ($counts, $cutoff): bool {
                if ($row['wordle'] === null || empty($row['day'])) {
                    return false;
                }
                $w = $row['word'];
                return ($counts[$w] ?? 0) === 1
                    && $row['day'] < $cutoff;
            }
        ));
        // poi le parole già uscite anni fa
        array_push($ranked, ...$this->ordinaDizionario(array_column($past_words_filter1, 'word'), $probs, posWeight: 0.5));

        // poi la lista EXT
        array_push($ranked, ...$this->ordinaDizionario(array_column($ext_words, 'word'), $probs, posWeight: 0.5));

        $past_words_filter2 = array_values(array_filter(
            $past_words,
            static function (array $row) use ($counts, $cutoff): bool {
                if ($row['wordle'] === null || empty($row['day'])) {
                    return false;
                }
                $w = $row['word'];
                return ($counts[$w] ?? 0) === 1
                    && $row['day'] >= $cutoff;
            }
        ));
        // poi le parole già uscite di recente
        array_push($ranked, ...$this->ordinaDizionario(array_column($past_words_filter2, 'word'), $probs, posWeight: 0.5));

        return $this->simulaPartitaBot($sol, $ranked);
    }

    public function postIndex()
    {
        $word = request()->getPost('word');
        if ($word) {
            $sol = strtoupper(trim($word));
            if ((strlen($sol) == 5) &&                 // 5 chars
                (strspn($sol, $this->alphabet) == 5)    // all literals
            ) {
                $this->data['sol'] = $sol;
                $this->data['res'] = $this->playWordleNew($sol);
                if (null === $this->data['res']) {
                    $this->data['error'] = "Word \"$sol\" is not in my dictionary!";
                }
            } else {
                $this->data['error'] = "Word \"$sol\" not correct!";
            }
        }
        return view('index', $this->data);
    }
}
