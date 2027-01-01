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
    /*
    // calculates the probability of a word
    // based on letter statistics
    private function wordVal($word)
    {
        $res = 0;
        for ($i = 0; $i < strlen($word); $i++)
            $res += $this->char_values[ord($word[$i])];
        return $res;
    }

    // starting from an array of words
    // creates the list to be played, sorted by probability
    private function create_list($words)
    {
        $res = array();
        foreach ($words as $w) {
            $res[] = [$this->wordVal(implode("", array_unique(str_split($w)))), $w];
        }
        rsort($res);
        reset($res);
        return $res;
    }

    // play Wordle trying to guess word $sol
    private function playWordle($sol)
    {
        // load all words that have already appeared and calculate letter usage statistics
        $wordle = array_filter($this->data['words'], fn($item) => $item['wordle'] !== null);
        $wordles = array_column($wordle, 'word');
        $wordle_str = implode("", $wordles);
        $this->char_values = count_chars($wordle_str, 1);

        // load all possible words (standard dictionary) and sort them by probability
        $official = array_filter($this->data['words'], fn($item) => (($item['ext'] == 0) && ($item['wordle'] === null)));
        $off = array_column($official, 'word');
        $words_sel = $this->create_list($off);

        $ext = false; // true if working with the extended list
        $rep = false; // true if working with past used words
        $tries = array();
        // first attempt (first word of the sorted array $word_sel)
        $try = current($words_sel)[1];
        $tries[1] = $try;
        if ($try != $sol) {
            $end = false;
            $num_t = 2;
            while (!$end) {
                // attempt $num_t with previous info
                $p_arr = array();
                $p_arr_not = array();
                for ($i = 0; $i < 5; $i++) {
                    $p_arr[$i] = "";
                    $p_arr_not[$i] = "";
                }
                $not = "";
                $in = "";
                $double = array();
                // analysis of previous attempts
                for ($t = 1; $t < $num_t; $t++) {
                    for ($i = 0; $i < 5; $i++) {
                        $l = $tries[$t][$i];
                        if (strpos($sol, $l) === false)
                            $not .= $l; // gray
                        else {
                            if ($sol[$i] == $l)
                                $p_arr[$i] = $l; // green
                            else {
                                $p_arr_not[$i] .= $l;
                                $in .= $l; // yellow
                                // double letters ? (to be improved...)
                                if ((substr_count($tries[$t], $l) > 1) && (substr_count($sol, $l) > 1)) {
                                    $double[$l] = min(substr_count($tries[$t], $l), substr_count($sol, $l));
                                }
                            }
                        }
                    }
                }
                // create the pattern with the letters OK and those to be excluded
                $pattern = "/";
                for ($i = 0; $i < 5; $i++) {
                    if ($p_arr[$i] != "") {
                        $pattern .= $p_arr[$i];
                    } else {
                        $pattern .= "[^" . $not . $p_arr_not[$i] . "]";
                    }
                }
                $pattern .= "/";
                $found = false;
                while (!$found) {
                    // takes the next word from the sorted array $word_sel
                    $t = next($words_sel);
                    // word not found after $num_t attempts
                    if ($t === false) {
                        if ($ext) {
                            if ($rep) {
                                // already tried all the lists (official, extended, already released)
                                // Word $sol is not dictionary
                                return null;
                            } else {
                                // already looking for the extended list
                                // try to replay past used words
                                $rep = true;
                                $words_sel = $this->create_list($wordles);
                            }
                        } else {
                            // the word is not in the OFFICIAL list, look for it in the extended list
                            $ext = true;
                            $words_ext_arr = array_filter($this->data['words'], fn($item) => $item['ext'] == 1);
                            $words_ext = array_column($words_ext_arr, 'word');
                            $words_sel = $this->create_list($words_ext);
                        }
                        $try = current($words_sel)[1];
                    } else {
                        $try = $t[1];
                    }
                    // check if the word found matches the pattern
                    if (preg_match($pattern, $try)) {
                        $found = true;
                        //verify that the word found also matches all the other letters it must contain
                        for ($i = 0; $i < strlen($in); $i++) {
                            if (!preg_match("/" . $in[$i] . "/", $try))
                                $found = false;
                        }
                        // check for duplicates letters
                        foreach ($double as $dk => $dv) {
                            if (substr_count($try, $dk) < $dv) {
                                $found = false;
                            }
                        }
                    }
                }
                $tries[$num_t] = $try;
                if (($try == $sol) || ($num_t == 6))
                    $end = true;
                else
                    $num_t++;
            }
        }

        return $tries;
    }

    // format result array of Words ($res) with colors
    private function formatWords($res, $sol)
    {
        $colors = array();
        $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
        $aa = array();
        for ($i = 0; $i < strlen($alphabet); $i++) {
            $aa[substr($alphabet, $i, 1)] = 0;
        }
        $sa = str_split($sol);
        foreach ($res as $k => $w) {
            $colors[$k] = array();
            $wa = str_split($w);
            for ($i = 0; $i < 5; $i++) {
                if ($wa[$i] == $sa[$i]) { // GREEN
                    $col = 2;
                    $aa[$wa[$i]] = 2;
                } elseif (!in_array($wa[$i], $sa)) { // GRAY
                    $col = 0;
                    if (($aa[$wa[$i]] != 2) && ($aa[$wa[$i]] != 1))
                        $aa[$wa[$i]] = 0;
                } else {
                    if (substr_count($sol, $wa[$i]) >= substr_count($w, $wa[$i])) { // YELLOW
                        $col = 1;
                        if ($aa[$wa[$i]] != 2)
                            $aa[$wa[$i]] = 1;
                    } else {
                        $tot = 0;
                        $greens = 0;
                        for ($j = 0; $j < 5; $j++) {
                            if ($sa[$j] == $wa[$i]) {
                                $tot = $tot + 1;
                                if ($sa[$j] == $wa[$j]) {
                                    $greens = $greens + 1;
                                }
                            }
                        }
                        $yellows = $tot - $greens;
                        if ($yellows == 0) { // GRAY
                            $col = 0;
                            if (($aa[$wa[$i]] != 2) && ($aa[$wa[$i]] != 1))
                                $aa[$wa[$i]] = 0;
                        } else {
                            for ($j = 0; $j < $i; $j++) {
                                if (($wa[$j] == $wa[$i]) && ($wa[$j] != $sa[$j])) {
                                    $yellows = $yellows - 1;
                                }
                            }
                            if ($yellows <= 0) { // GRAY
                                $col = 0;
                                if (($aa[$wa[$i]] != 2) && ($aa[$wa[$i]] != 1))
                                    $aa[$wa[$i]] = 0;
                            } else { // YELLOW
                                $col = 1;
                                if ($aa[$wa[$i]] != 2)
                                    $aa[$wa[$i]] = 1;
                            }
                        }
                    }
                }
                $colors[$k][$i] = $col;
            }
        }
        return $colors;
    }
*/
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
