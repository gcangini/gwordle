<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Calcola statistiche storiche, medagliere olimpico (regola ex-aequo 1-1-3),
 * record mensili, strisce e Albo d'Oro per la vista Statistics di gWordle.
 *
 * Posizione suggerita: app/Libraries/StatsService.php
 */
class StatsService
{
    // ------------------------------------------------------------------
    // Configurazione schema DB (adatta qui se i nomi colonne differiscono)
    // ------------------------------------------------------------------
    private const TABLE_USERS   = 'user';
    private const TABLE_GAMES   = 'games';
    private const TABLE_SCORES  = 'scores';

    private const COL_USER_ID   = 'id';
    private const COL_USER_NAME = 'nick';      // es. 'name' oppure 'username'
    private const COL_GAME_ID   = 'id';
    private const COL_GAME_DATE = 'day';      // es. 'date' oppure 'day' (formato YYYY-MM-DD)
    private const COL_SCORE_UID = 'user_id';
    private const COL_SCORE_GID = 'game_id';
    private const COL_SCORE_TRY = 'tries';

    // ------------------------------------------------------------------
    // Regole di gioco e calcolo
    // ------------------------------------------------------------------
    private const TIMEZONE                     = 'Europe/Rome';
    private const VETERAN_MIN_CHAMPS           = 5;
    private const AVG_TRIES_FOR_MISS           = 8;     // X vale 8 nella media, come in Championship
    private const MIN_GAMES_FOR_CLOSED_CHAMP   = 1;     // Partite minime nel mese per contare #champ e record mensili
    private const EXCLUDE_CURRENT_FROM_DAILY   = false; // true = esclude mese in corso anche da #games/Pts/strisce

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Restituisce il payload JSON completo atteso da public/js/stats.js.
     *
     * @param string $period 'all' oppure anno a 4 cifre (es. '2026')
     */
    public function getStatsPayload(string $period = 'all'): array
    {
        $period = $this->normalizePeriod($period);
        $currentYm = (new DateTimeImmutable('first day of this month midnight', new DateTimeZone(self::TIMEZONE)))
            ->format('Y-m');

        $rows = $this->fetchRawScores();

        // 1. Organizza i punteggi per singola partita (game_id) e raccoglie anagrafica giocatori
        $gamesMap   = [];
        $playersMap = [];

        foreach ($rows as $r) {
            $gid   = (int) $r['game_id'];
            $uid   = (int) $r['user_id'];
            $tries = ($r['tries'] === null || $r['tries'] === '') ? 0 : (int) $r['tries'];
            $date  = substr((string) $r['game_date'], 0, 10); // YYYY-MM-DD
            $ym    = substr($date, 0, 7);                     // YYYY-MM

            if (! isset($playersMap[$uid])) {
                $playersMap[$uid] = (string) $r['user_name'];
            }

            if (! isset($gamesMap[$gid])) {
                $gamesMap[$gid] = [
                    'game_id' => $gid,
                    'date'    => $date,
                    'ym'      => $ym,
                    'year'    => substr($ym, 0, 4),
                    'scores'  => [],
                ];
            }

            $gamesMap[$gid]['scores'][$uid] = $tries;
        }

        // Ordine cronologico rigoroso (essenziale per il calcolo delle strisce)
        uasort($gamesMap, static function (array $a, array $b): int {
            return [$a['date'], $a['game_id']] <=> [$b['date'], $b['game_id']];
        });

        // 2. Calcola esiti giornalieri e aggregati mensili per TUTTI i mesi
        //    (serve per costruire Albo d'Oro completo e elenco anni disponibili)
        $monthlyByYm = []; // [ym][uid] => stats mensili
        $dailyEvents = []; // lista ordinata di eventi giornalieri già valutati

        foreach ($gamesMap as $game) {
            $ym     = $game['ym'];
            $year   = $game['year'];
            $scores = $game['scores'];

            // Trova il miglior numero di tentativi (1..6) della giornata
            $minSolvedTries = null;
            foreach ($scores as $tries) {
                if ($this->isSolved($tries)) {
                    if ($minSolvedTries === null || $tries < $minSolvedTries) {
                        $minSolvedTries = $tries;
                    }
                }
            }

            $winners = [];
            if ($minSolvedTries !== null) {
                foreach ($scores as $uid => $tries) {
                    if ($tries === $minSolvedTries) {
                        $winners[$uid] = true;
                    }
                }
            }

            $winnerCount = count($winners);
            $dayOutcomes = [];

            foreach ($scores as $uid => $tries) {
                $solved  = $this->isSolved($tries);
                $isWin   = isset($winners[$uid]);
                $isSolo  = $isWin && $winnerCount === 1;
                $isMiss  = ! $solved;

                if ($isSolo) {
                    $pts = 3;
                } elseif ($isWin) {
                    $pts = 2;
                } elseif ($solved) {
                    $pts = 1;
                } else {
                    $pts = -1;
                }

                $avgTriesVal = $solved ? $tries : self::AVG_TRIES_FOR_MISS;

                $dayOutcomes[$uid] = [
                    'pts'     => $pts,
                    'tries'   => $avgTriesVal,
                    'is_win'  => $isWin,
                    'is_solo' => $isSolo,
                    'is_miss' => $isMiss,
                ];

                // Aggregazione mensile (usata per mesi conclusi)
                if (! isset($monthlyByYm[$ym][$uid])) {
                    $monthlyByYm[$ym][$uid] = [
                        'uid'       => $uid,
                        'name'      => $playersMap[$uid],
                        'points'    => 0,
                        'games'     => 0,
                        'tries_sum' => 0,
                        'wins'      => 0,
                        'solo_wins' => 0,
                    ];
                }

                $monthlyByYm[$ym][$uid]['points']    += $pts;
                $monthlyByYm[$ym][$uid]['games']     += 1;
                $monthlyByYm[$ym][$uid]['tries_sum'] += $avgTriesVal;
                if ($isWin) {
                    $monthlyByYm[$ym][$uid]['wins'] += 1;
                }
                if ($isSolo) {
                    $monthlyByYm[$ym][$uid]['solo_wins'] += 1;
                }
            }

            $dailyEvents[] = [
                'ym'       => $ym,
                'year'     => $year,
                'outcomes' => $dayOutcomes,
            ];
        }

        // 3. Costruisce Albo d'Oro, medaglie e record mensili sui soli mesi CONCLUSI (ym < currentYm)
        $alboByYear       = [];
        $availableYears   = [];
        $closedMonthsList = [];
        $closedInPeriod   = 0;

        // Statistiche per giocatore nel periodo selezionato
        $playerStats = [];
        $ensurePlayer = function (int $uid) use (&$playerStats, $playersMap): void {
            if (isset($playerStats[$uid])) {
                return;
            }
            $playerStats[$uid] = [
                'id'                  => $uid,
                'name'                => $playersMap[$uid] ?? ('User #' . $uid),
                'champs'              => 0,
                'gold'                => 0,
                'silver'              => 0,
                'bronze'              => 0,
                'games'               => 0,
                'wins'                => 0,
                'solo_wins'           => 0,
                'misses'              => 0,
                'pts_total'           => 0,
                'tries_sum'           => 0,
                'max_pt'              => null,
                'best_month_ym'       => null,
                'min_avg'             => null,
                'min_avg_ym'          => null,
                'max_win'             => 0,
                'max_solo_win'        => 0,
                'max_win_streak'      => 0,
                'max_solo_win_streak' => 0,
                'max_no_x_streak'     => 0,
                'current_no_x_streak' => 0,
                'max_x_streak'        => 0,
            ];
        };

        $globalChampsByUid = [];

        // Ordina i mesi dal più recente al più vecchio per l'Albo d'Oro
        krsort($monthlyByYm);

        foreach ($monthlyByYm as $ym => $monthPlayers) {
            $year = substr($ym, 0, 4);
            $availableYears[$year] = true;

            // Esclude il mese in corso (e qualsiasi mese futuro) da medaglie, #champ e record mensili
            if ($ym >= $currentYm) {
                continue;
            }

            $closedMonthsList[] = $ym;

            // Filtra i partecipanti con almeno MIN_GAMES_FOR_CLOSED_CHAMP partite nel mese
            $standings = array_values(array_filter(
                $monthPlayers,
                static fn(array $mp): bool => $mp['games'] >= self::MIN_GAMES_FOR_CLOSED_CHAMP
            ));

            if ($standings === []) {
                continue;
            }

            // Ordina per punti decrescenti (stessa regola di Championship::getData() / renderPodium())
            usort($standings, static function (array $a, array $b): int {
                if ($b['points'] !== $a['points']) {
                    return $b['points'] <=> $a['points'];
                }
                return strcasecmp($a['name'], $b['name']);
            });

            // Assegnazione posizioni olimpiche 1-1-3
            $ranked     = [];
            $rankCounts = [1 => 0, 2 => 0, 3 => 0];
            $podium     = [];

            foreach ($standings as $idx => $entry) {
                if ($idx > 0 && $entry['points'] === $standings[$idx - 1]['points']) {
                    $rank = $ranked[$idx - 1]['rank'];
                } else {
                    $rank = $idx + 1;
                }

                $entry['rank'] = $rank;
                $ranked[] = $entry;

                if ($rank <= 3) {
                    $rankCounts[$rank]++;
                    $podium[] = [
                        'pos'  => $rank,
                        'name' => $entry['name'],
                    ];
                }
            }

            // Nota automatica in caso di ex-aequo sul podio
            $tieNotes = [];
            if ($rankCounts[1] > 1) {
                $tieNotes[] = "Tie for 1st place → {$rankCounts[1]} golds, silver skipped";
            }
            if ($rankCounts[2] > 1) {
                $tieNotes[] = "Tie for 2nd place → {$rankCounts[2]} silvers, bronze skipped";
            }
            if ($rankCounts[3] > 1) {
                $tieNotes[] = "Tie for 3rd place → {$rankCounts[3]} bronzes";
            }

            $alboByYear[$year][] = [
                'ym'       => $ym,
                'tie_note' => $tieNotes !== [] ? implode(' · ', $tieNotes) : null,
                'podium'   => $podium,
            ];

            foreach ($ranked as $entry) {
                $uid = $entry['uid'];
                $globalChampsByUid[$uid] = ($globalChampsByUid[$uid] ?? 0) + 1;
            }

            // Aggiorna medaglie, #champ e record mensili se il mese rientra nel periodo richiesto
            if ($period === 'all' || $year === $period) {
                $closedInPeriod++;

                foreach ($ranked as $entry) {
                    $uid = $entry['uid'];
                    $ensurePlayer($uid);

                    $playerStats[$uid]['champs'] += 1;

                    if ($entry['rank'] === 1) {
                        $playerStats[$uid]['gold'] += 1;
                    } elseif ($entry['rank'] === 2) {
                        $playerStats[$uid]['silver'] += 1;
                    } elseif ($entry['rank'] === 3) {
                        $playerStats[$uid]['bronze'] += 1;
                    }

                    // Best month points
                    if ($playerStats[$uid]['max_pt'] === null || $entry['points'] > $playerStats[$uid]['max_pt']) {
                        $playerStats[$uid]['max_pt']        = $entry['points'];
                        $playerStats[$uid]['best_month_ym'] = $ym;
                    }

                    // Best month avg (min_avg)
                    $monthAvg = round($entry['tries_sum'] / $entry['games'], 2);
                    if ($playerStats[$uid]['min_avg'] === null || $monthAvg < $playerStats[$uid]['min_avg']) {
                        $playerStats[$uid]['min_avg']    = $monthAvg;
                        $playerStats[$uid]['min_avg_ym'] = $ym;
                    }

                    // Max monthly wins / solo wins
                    if ($entry['wins'] > $playerStats[$uid]['max_win']) {
                        $playerStats[$uid]['max_win'] = $entry['wins'];
                    }
                    if ($entry['solo_wins'] > $playerStats[$uid]['max_solo_win']) {
                        $playerStats[$uid]['max_solo_win'] = $entry['solo_wins'];
                    }
                }
            }
        }

        // 4. Calcola statistiche giornaliere cumulative e strisce nel periodo selezionato
        $curWinStreak     = [];
        $curSoloWinStreak = [];
        $curNoXStreak     = [];
        $curXStreak       = [];

        foreach ($dailyEvents as $event) {
            if ($period !== 'all' && $event['year'] !== $period) {
                continue;
            }
            if (self::EXCLUDE_CURRENT_FROM_DAILY && $event['ym'] >= $currentYm) {
                continue;
            }

            $outcomes = $event['outcomes'];

            // Chi non ha giocato oggi interrompe eventuali win streak attive
            foreach ($curWinStreak as $uid => $val) {
                if (! isset($outcomes[$uid])) {
                    $curWinStreak[$uid] = 0;
                    $curSoloWinStreak[$uid] = 0;
                }
            }

            foreach ($outcomes as $uid => $out) {
                $ensurePlayer($uid);

                $playerStats[$uid]['games']     += 1;
                $playerStats[$uid]['pts_total'] += $out['pts'];
                $playerStats[$uid]['tries_sum'] += $out['tries'];

                if ($out['is_win']) {
                    $playerStats[$uid]['wins'] += 1;
                    $curWinStreak[$uid] = ($curWinStreak[$uid] ?? 0) + 1;
                    if ($curWinStreak[$uid] > $playerStats[$uid]['max_win_streak']) {
                        $playerStats[$uid]['max_win_streak'] = $curWinStreak[$uid];
                    }
                } else {
                    $curWinStreak[$uid] = 0;
                }

                if ($out['is_solo']) {
                    $playerStats[$uid]['solo_wins'] += 1;
                    $curSoloWinStreak[$uid] = ($curSoloWinStreak[$uid] ?? 0) + 1;
                    if ($curSoloWinStreak[$uid] > $playerStats[$uid]['max_solo_win_streak']) {
                        $playerStats[$uid]['max_solo_win_streak'] = $curSoloWinStreak[$uid];
                    }
                } else {
                    $curSoloWinStreak[$uid] = 0;
                }

                // Strisce No-X e X sulle partite giocate dal singolo utente
                if ($out['is_miss']) {
                    $playerStats[$uid]['misses'] += 1;
                    $curNoXStreak[$uid] = 0;
                    $curXStreak[$uid]   = ($curXStreak[$uid] ?? 0) + 1;
                    if ($curXStreak[$uid] > $playerStats[$uid]['max_x_streak']) {
                        $playerStats[$uid]['max_x_streak'] = $curXStreak[$uid];
                    }
                } else {
                    $curXStreak[$uid]   = 0;
                    $curNoXStreak[$uid] = ($curNoXStreak[$uid] ?? 0) + 1;
                    if ($curNoXStreak[$uid] > $playerStats[$uid]['max_no_x_streak']) {
                        $playerStats[$uid]['max_no_x_streak'] = $curNoXStreak[$uid];
                    }
                }
            }
        }

        // Finalizza avg_all e current_no_x_streak
        $playersOut = [];
        foreach ($playerStats as $uid => $ps) {
            if ($ps['games'] === 0 && $ps['champs'] === 0) {
                continue;
            }

            $ps['avg_all'] = $ps['games'] > 0
                ? round($ps['tries_sum'] / $ps['games'], 2)
                : null;
            $ps['current_no_x_streak'] = $curNoXStreak[$uid] ?? 0;
            $globalChamps          = $globalChampsByUid[$uid] ?? 0;
            $ps['champs_all_time'] = $globalChamps;
            $ps['is_veteran']      = $globalChamps >= self::VETERAN_MIN_CHAMPS;

            unset($ps['tries_sum']);
            $playersOut[] = $ps;
        }


        // Anni disponibili ordinati dal più recente al più vecchio
        $yearsSorted = array_keys($availableYears);
        rsort($yearsSorted, SORT_NUMERIC);
        krsort($alboByYear, SORT_NUMERIC);

        $availablePeriods = array_merge(['all'], $yearsSorted);
        $lastClosedYm     = $closedMonthsList[0] ?? null;

        $label = $period === 'all'
            ? 'All time'
            : sprintf('Season %s (%d completed)', $period, $closedInPeriod);

        return [
            'meta' => [
                'current_ym_excluded' => $currentYm,
                'last_closed_ym'      => $lastClosedYm,
                'veteran_min_champs'  => self::VETERAN_MIN_CHAMPS,
                'available_periods'   => $availablePeriods,
            ],
            'label'        => $label,
            'players'      => $playersOut,
            'albo_by_year' => $alboByYear,
        ];
    }

    /**
     * Recupera tutti i punteggi con una singola query SQL (veloce e leggera).
     */
    private function fetchRawScores(): array
    {
        return $this->db->table(self::TABLE_SCORES . ' s')
            ->select(sprintf(
                's.%s AS user_id, s.%s AS game_id, s.%s AS tries, g.%s AS game_date, u.%s AS user_name',
                self::COL_SCORE_UID,
                self::COL_SCORE_GID,
                self::COL_SCORE_TRY,
                self::COL_GAME_DATE,
                self::COL_USER_NAME
            ))
            ->join(self::TABLE_GAMES . ' g', 'g.' . self::COL_GAME_ID . ' = s.' . self::COL_SCORE_GID)
            ->join(self::TABLE_USERS . ' u', 'u.' . self::COL_USER_ID . ' = s.' . self::COL_SCORE_UID)
            ->orderBy('g.' . self::COL_GAME_DATE, 'ASC')
            ->orderBy('g.' . self::COL_GAME_ID, 'ASC')
            ->get()
            ->getResultArray();
    }

    private function isSolved(int $tries): bool
    {
        return $tries >= 1 && $tries <= 6;
    }

    private function normalizePeriod(string $period): string
    {
        $period = trim($period);
        if ($period === 'all' || preg_match('/^\d{4}$/', $period) === 1) {
            return $period;
        }
        return 'all';
    }
}
