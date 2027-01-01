<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use App\Models\WordsModel;
use App\Models\GamesModel;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;
use Dom\HTMLDocument;

class SyncService
{
    private const TIMEZONE = 'Europe/Rome';

    // Usato solo come fallback se la tabella `games` fosse completamente vuota
    private const FALLBACK_EPOCH_DATE = '2021-06-19'; // Wordle #0
    private const FALLBACK_EPOCH_ID   = 0;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Entry point giornaliero:
     * 1) Crea le righe mancanti in `games` e `championship` fino al mese corrente
     * 2) Scarica e salva le parole mancanti in `games.word`
     */
    public function runDaily(): array
    {
        $monthsReport = $this->ensureMonthsUpToToday();
        $wordsUpdated = $this->syncMissingWords();

        return [
            'months'        => $monthsReport,
            'words_updated' => $wordsUpdated,
        ];
    }

    /**
     * Controlla dall'ultimo mese presente in `championship` fino al mese corrente.
     * Se il cron salta uno o più giorni (o addirittura un mese intero), recupera tutto in ordine.
     */
    public function ensureMonthsUpToToday(): array
    {
        $tz                = new DateTimeZone(self::TIMEZONE);
        $currentMonthStart = new DateTimeImmutable('first day of this month 00:00:00', $tz);

        $lastChamp = $this->db->table('championship')
            ->select('ym')
            ->orderBy('ym', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($lastChamp && ! empty($lastChamp['ym'])) {
            $cursor = new DateTimeImmutable($lastChamp['ym'] . '-01 00:00:00', $tz);
            // Salvaguardia nel caso esistesse già un mese futuro inserito a mano
            if ($cursor > $currentMonthStart) {
                $cursor = $currentMonthStart;
            }
        } else {
            // Primo avvio su DB vuoto: prepara solo il mese corrente
            $cursor = $currentMonthStart;
        }

        $anchor = $this->getWordleAnchor();
        $report = [];

        while ($cursor <= $currentMonthStart) {
            $report[$cursor->format('Y-m')] = $this->ensureMonthExists($cursor, $anchor);
            $cursor = $cursor->modify('+1 month');
        }

        return $report;
    }

    /**
     * Garantisce in modo idempotente la presenza di:
     * - tutte le righe giornaliere in `games` per il mese di $monthStart
     * - la relativa riga in `championship` con `ym`, `start_id`, `end_id` (`note` resta NULL)
     */
    public function ensureMonthExists(DateTimeImmutable $monthStart, ?array $anchor = null): array
    {
        $anchor ??= $this->getWordleAnchor();

        $ym       = $monthStart->format('Y-m');
        $firstDay = $monthStart->format('Y-m-01');
        $lastDay  = $monthStart->format('Y-m-t');

        $champCreated  = false;
        $gamesInserted = 0;

        $this->db->transBegin();

        try {
            // 1. Legge le partite eventualmente già presenti in `games` per questo mese
            $existingRows = $this->db->table('games')
                ->select('id, day')
                ->where('day >=', $firstDay)
                ->where('day <=', $lastDay)
                ->get()
                ->getResultArray();

            $existingByDay = [];
            foreach ($existingRows as $r) {
                $existingByDay[substr((string) $r['day'], 0, 10)] = (int) $r['id'];
            }

            // 2. Calcola tutte le date del mese in UTC (immune a cambi ora legale/solare)
            $utc    = new DateTimeZone('UTC');
            $start  = new DateTimeImmutable($firstDay . ' 00:00:00', $utc);
            $endInc = new DateTimeImmutable($lastDay . ' 00:00:00', $utc);
            $period = new DatePeriod($start, new DateInterval('P1D'), $endInc->modify('+1 day'));

            $batch   = [];
            $startId = null;
            $endId   = null;

            foreach ($period as $dayUtc) {
                $dateStr = $dayUtc->format('Y-m-d');

                if (isset($existingByDay[$dateStr])) {
                    $gameId = $existingByDay[$dateStr];
                } else {
                    $gameId  = $this->computeWordleId($dayUtc, $anchor);
                    $batch[] = [
                        'id'   => $gameId,
                        'day'  => $dateStr,
                        'word' => null,
                    ];
                }

                if ($startId === null) {
                    $startId = $gameId;
                }
                $endId = $gameId;
            }

            // 3. Inserisce in blocco i giorni mancanti in `games`
            if ($batch !== []) {
                $this->db->table('games')->insertBatch($batch);
                $gamesInserted = count($batch);
            }

            // 4. Inserisce la riga in `championship` se `ym` non esiste ancora
            $champRow = $this->db->table('championship')
                ->select('id')
                ->where('ym', $ym)
                ->get()
                ->getRowArray();

            if ($champRow) {
                $championshipId = (int) $champRow['id'];
            } else {
                $this->db->table('championship')->insert([
                    'ym'       => $ym,
                    'start_id' => $startId,
                    'end_id'   => $endId,
                ]);
                $championshipId = (int) $this->db->insertID();
                $champCreated   = true;
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException("Transazione fallita per il mese {$ym}");
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return [
            'championship_id' => $championshipId,
            'ym'              => $ym,
            'start_id'        => $startId,
            'end_id'          => $endId,
            'champ_created'   => $champCreated,
            'games_inserted'  => $gamesInserted,
        ];
    }

    /**
     * Ricava la coppia (id, day) dall'ultima partita presente in `games`.
     * Garantisce continuità esatta con gli ID Wordle già salvati su DB.
     *
     * @return array{id: int, date: DateTimeImmutable}
     */
    private function getWordleAnchor(): array
    {
        $lastGame = $this->db->table('games')
            ->select('id, day')
            ->orderBy('day', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $utc = new DateTimeZone('UTC');

        if ($lastGame && ! empty($lastGame['day'])) {
            return [
                'id'   => (int) $lastGame['id'],
                'date' => new DateTimeImmutable(substr((string) $lastGame['day'], 0, 10) . ' 00:00:00', $utc),
            ];
        }

        return [
            'id'   => self::FALLBACK_EPOCH_ID,
            'date' => new DateTimeImmutable(self::FALLBACK_EPOCH_DATE . ' 00:00:00', $utc),
        ];
    }

    /**
     * Calcola l'ID Wordle per una data UTC a partire dall'ancora.
     *
     * @param array{id: int, date: DateTimeImmutable} $anchor
     */
    private function computeWordleId(DateTimeImmutable $targetDateUtc, array $anchor): int
    {
        $diffDays = (int) $anchor['date']->diff($targetDateUtc)->format('%r%a');
        return $anchor['id'] + $diffDays;
    }

    /**
     * Integra qui il tuo codice che scarica le parole uscite e aggiorna `games.word`.
     * Esempio query per sapere quali giorni mancano:
     *   $today = (new DateTimeImmutable('today', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d');
     *   $missing = $this->db->table('games')
     *       ->where('word', null)
     *       ->where('day <=', $today)
     *       ->orderBy('day', 'ASC')
     *       ->get()->getResultArray();
     */
    private function syncMissingWords(): int
    {
        // TODO: inserisci/richiama qui la tua logica già pronta
        $url = 'https://www.fiveforks.com/wordle/';
        $words_model = model(WordsModel::class);
        $games_model = model(GamesModel::class);
        $last = $words_model->orderBy('day DESC')->first();
        /*        $last = $this->db->table('words')
            ->orderBy('day', 'DESC')
            ->getRowArray();*/
        try {
            $ch = curl_init($url);
            //          curl_setopt($ch, CURLOPT_HEADER, 0);
            // This user-agent is useful for bypassing any blocks by Cloudflare
            // (thanks to Jeb from Five-forks who configured an allow rule for ‘gcangini’).
            curl_setopt($ch, CURLOPT_USERAGENT, "gcangini");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $html_str = curl_exec($ch);
            //Deprecated: it has no effect
            //curl_close($ch);
            $html = HTMLDocument::createFromString($html_str, LIBXML_NOERROR);
            $block = $html->getElementById('chronlist')->textContent;
            if (isset($block) && is_string($block)) {
                $pattern = "/(.{5})\s([^\s]+)\s(\d\d)\/(\d\d)\/(\d\d)/";
                $rows = explode("\n", $block);
                $matches = array();
                $end = false;
                $i = 1;
                $c = 0;
                while (!$end) {
                    if (preg_match($pattern, $rows[$i], $matches)) {
                        $new = [
                            "word"      => $matches[1],
                            "wordle"    => $matches[2],
                            "day"       => "20" . $matches[5] . "-" . $matches[3] . "-" . $matches[4],
                            "ext"       => 0
                        ];
                        if ($matches[2] == $last['wordle']) {
                            $end = true;
                        } else {
                            // NEW WORD found -> insert on db
                            $exist_word = $words_model->where("word", $matches[1])->first();
                            if ($exist_word && is_null($exist_word['wordle'])) { // update
                                $new['id'] = $exist_word['id'];
                            }
                            $words_model->save($new);
                            $data = ['word' => $new['word']];
                            $games_model->update($new['wordle'], $data);
                            $c++;
                        }
                    } else {
                        $end = true;
                    }
                    $i++;
                    if ($i == count($rows))
                        $end = true;
                }
                if ($c != 0) {
                    return $c;
                }
            }
        } catch (\Exception $e) {
            return -1;
        }
        return 0;
    }
}
