<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\UserModel;
use App\Models\GamesModel;
use App\Models\ScoresModel;

class Championship extends BaseController
{
    /**
     * Endpoint AJAX chiamato da loadChampionshipData(ym)
     * GET /championship/data?ym=2026-12  (oppure /championship/data/2026-12)
     *
     * Restituisce JSON: { players: [...], rows: [...], standings: [...] }
     */
    public function getData(?string $ym = null): ResponseInterface
    {
        $ym = $ym ?? $this->request->getGet('ym') ?? date('Y-m');

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['error' => 'Formato mese non valido. Atteso YYYY-MM.']);
        }

        $db = \Config\Database::connect();

        // 1. Recupera l'intervallo partite dalla tabella championship (con fallback su day)
        $champ = $db->table('championship')
            ->where('ym', $ym)
            ->get()
            ->getRowArray();

        $gamesBuilder = $db->table('games')->orderBy('id', 'ASC');

        if ($champ) {
            $gamesBuilder
                ->where('id >=', (int) $champ['start_id'])
                ->where('id <=', (int) $champ['end_id']);
        } else {
            $firstDay = $ym . '-01';
            $gamesBuilder
                ->where('day >=', $firstDay)
                ->where('day <=', date('Y-m-t', strtotime($firstDay)));
        }
        //dd($champ, $gamesBuilder->getCompiledSelect(false)); // DUMP & DIE (DEBUG)
        $games = $gamesBuilder->get()->getResultArray();

        if (empty($games)) {
            return $this->response->setJSON([
                'ym'        => $ym,
                'note'      => $champ['note'] ?? null,
                'players'   => [],
                'rows'      => [],
                'standings' => [],
            ]);
        }

        $gameIds = array_map(static fn($g) => (int) $g['id'], $games);

        // 2. Recupera i giocatori attivi nel mese selezionato
        $users = $db->table('user u')
            ->select('u.id, u.nick AS name')
            ->join('scores s', 's.user_id = u.id', 'inner')
            ->whereIn('s.game_id', $gameIds)
            ->groupBy('u.id, u.nick')
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();

        // 3. Recupera tutti i punteggi del mese e indicizzali per [game_id][user_id]
        $rawScores = $db->table('scores')
            ->select('game_id, user_id, tries')
            ->whereIn('game_id', $gameIds)
            ->get()
            ->getResultArray();

        $scoreMatrix = [];
        foreach ($rawScores as $s) {
            $gid = (int) $s['game_id'];
            $uid = (int) $s['user_id'];
            $scoreMatrix[$gid][$uid] = [
                'played' => true,
                'tries'  => $s['tries'] !== null ? (int) $s['tries'] : null,
            ];
        }

        // Inizializza accumulatori statistiche per giocatore
        $stats = [];
        foreach ($users as $u) {
            $uid = (int) $u['id'];
            $stats[$uid] = [
                'id'         => $uid,
                'name'       => $u['name'],
                'points'     => 0,
                'played'     => 0,
                'wins'       => 0,
                'solo_wins'  => 0,
                'misses'     => 0,
                'tries_sum'  => 0, // 'X' (not solved) vale 8 tentativi nella media
                'avg_tries'  => null,
            ];
        }

        // 4. Costruisci le righe giornaliere e calcola i punti secondo le regole del torneo
        //    - not solved ('X' / NULL): -1 pt (vale 8 nella media)
        //    - not played (assente):     0 pt
        //    - played (> min):          +1 pt
        //    - tied winner (= min):     +2 pt
        //    - single winner (= min):   +3 pt
        $rows = [];
        foreach ($games as $g) {
            $gid = (int) $g['id'];
            $dayScores = $scoreMatrix[$gid] ?? [];

            // Trova il minimo numero di tentativi tra chi ha risolto
            $minTries = null;
            foreach ($dayScores as $entry) {
                if ($entry['tries'] !== null) {
                    if ($minTries === null || $entry['tries'] < $minTries) {
                        $minTries = $entry['tries'];
                    }
                }
            }

            // Conta quanti giocatori hanno eguagliato il minimo
            $winnersCount = 0;
            if ($minTries !== null) {
                foreach ($dayScores as $entry) {
                    if ($entry['tries'] === $minTries) {
                        $winnersCount++;
                    }
                }
            }

            $rowCells = [];
            foreach ($users as $u) {
                $uid = (int) $u['id'];

                if (!isset($dayScores[$uid])) {
                    // Non giocata
                    $rowCells[$uid] = [
                        'user_id' => $uid,
                        'tries'   => null,
                        'display' => '',
                        'points'  => 0,
                        'status'  => 'not_played',
                    ];
                    continue;
                }

                $tries = $dayScores[$uid]['tries'];
                $stats[$uid]['played']++;

                if ($tries === null) {
                    // Non risolta ('X' / '-')
                    $pts = -1;
                    $stats[$uid]['points']    += $pts;
                    $stats[$uid]['misses']++;
                    $stats[$uid]['tries_sum'] += 8;

                    $rowCells[$uid] = [
                        'user_id' => $uid,
                        'tries'   => null,
                        'display' => 'X',
                        'points'  => $pts,
                        'status'  => 'not_solved',
                    ];
                } else {
                    // Risolta in 1..6 tentativi
                    $isWinner     = ($tries === $minTries);
                    $isSoloWinner = ($isWinner && $winnersCount === 1);

                    if ($isSoloWinner) {
                        $pts    = 3;
                        $status = 'single_winner';
                        $stats[$uid]['wins']++;
                        $stats[$uid]['solo_wins']++;
                    } elseif ($isWinner) {
                        $pts    = 2;
                        $status = 'tied_winner';
                        $stats[$uid]['wins']++;
                    } else {
                        $pts    = 1;
                        $status = 'played';
                    }

                    $stats[$uid]['points']    += $pts;
                    $stats[$uid]['tries_sum'] += $tries;

                    $rowCells[$uid] = [
                        'user_id' => $uid,
                        'tries'   => $tries,
                        'display' => (string) $tries,
                        'points'  => $pts,
                        'status'  => $status,
                    ];
                }
            }

            $rows[] = [
                //                'game_id'    => $gid,
                'date'       => $g['day'],
                'wordle_num' => $gid,
                'word'       => $g['word'],
                'min_tries'  => $minTries,
                'scores'     => $rowCells,
            ];
        }

        // 5. Calcola la media tentativi finale per ogni giocatore
        $players = [];
        foreach ($users as $u) {
            $uid = (int) $u['id'];
            $p   = $stats[$uid];
            $p['avg_tries_raw'] = $p['played'] > 0 ? ($p['tries_sum'] / $p['played']) : null;
            $p['avg_tries']     = $p['played'] > 0 ? round($p['avg_tries_raw'], 2) : null;
            unset($p['tries_sum']);
            $players[] = $p;
        }

        // 6. Calcola la classifica (standings) ordinata per punti DESC (con ex-aequo)
        $standings = $players;
        usort($standings, static function (array $a, array $b): int {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            $avgA = $a['avg_tries_raw'] ?? INF;
            $avgB = $b['avg_tries_raw'] ?? INF;
            if (abs($avgA - $avgB) > 1e-9) {
                return $avgA <=> $avgB;
            }
            if ($a['solo_wins'] !== $b['solo_wins']) {
                return $b['solo_wins'] <=> $a['solo_wins'];
            }
            return $a['id'] <=> $b['id'];
        });

        $currentRank = 0;
        $prevPoints  = null;
        foreach ($standings as $index => &$st) {
            if ($prevPoints === null || $st['points'] < $prevPoints) {
                $currentRank = $index + 1;
                $prevPoints  = $st['points'];
            }
            $st['rank'] = $currentRank;
            unset($st['avg_tries_raw']);
        }
        unset($st);

        foreach ($players as &$pl) {
            unset($pl['avg_tries_raw']);
        }
        unset($pl);

        return $this->response->setJSON([
            'ym'        => $ym,
            'note'      => $champ['note'] ?? null,
            'players'   => $players,
            'rows'      => $rows,
            'standings' => $standings,
        ]);
    }


    // funzione per aprire la pagina di inserimento score
    public function getInsert()
    {
        $user_model = model(UserModel::class);
        $this->data['users'] = $user_model
            ->select('id, nick')
            ->orderBy('id', 'ASC')
            ->findAll();

        $tz = new \DateTimeZone('Europe/Rome');
        $start = new \DateTimeImmutable('first day of this month midnight', $tz);
        $end = $start->modify('first day of next month');

        $games_model = model(GamesModel::class);
        $this->data['games'] = $games_model
            ->select('id, day')
            ->where('day >=', $start->format('Y-m-d'))
            ->where('day <', $end->format('Y-m-d'))
            ->orderBy('day', 'DESC')
            ->findAll();

        return view('insert', $this->data);
    }

    // funzione per inserimento score
    public function postInsert()
    {
        $post = $this->request->getPost(['user', 'game', 'score']);

        $rules = [
            'user'  => 'required|is_natural_no_zero|is_not_unique[user.id]',
            'game'  => 'required|is_natural_no_zero|is_not_unique[games.id]',
            'score' => 'permit_empty|integer|greater_than_equal_to[1]|less_than_equal_to[6]',
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->to('championship/insert')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $score = $post['score'];
        $tries = ($score === '' || $score === null) ? null : (int) $score;

        $data = [
            'user_id' => (int) $post['user'],
            'game_id' => (int) $post['game'],
            'tries'   => $tries,
        ];

        $score_model = model(ScoresModel::class);

        // Evita doppi inserimenti per lo stesso utente e la stessa partita
        $existing = $score_model
            ->where('user_id', $data['user_id'])
            ->where('game_id', $data['game_id'])
            ->first();

        if ($existing !== null) {
            return redirect()->to('championship/insert')
                ->withInput()
                ->with('errors', ['A score has already been submitted for this user and this game.']);
        }

        if ($score_model->insert($data) === false) {
            return redirect()->to('championship/insert')
                ->withInput()
                ->with('errors', ['Error saving the score.']);
        }

        return redirect()->to('championship/insert')->with('success', 'Score entered correctly.');
    }
}
