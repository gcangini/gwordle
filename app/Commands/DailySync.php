<?php

namespace App\Commands;

use App\Libraries\SyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DailySync extends BaseCommand
{
    protected $group       = 'gWordle';
    protected $name        = 'gwordle:daily-sync';
    protected $description = 'Crea il campionato mensile se mancante e sincronizza le nuove parole Wordle.';

    public function run(array $params)
    {
        try {
            $service = new SyncService();
            $result  = $service->runDaily();

            foreach ($result['months'] as $ym => $info) {
                CLI::write(sprintf(
                    '[%s] champ_id=%d (%d..%d) created=%s games_inserted=%d',
                    $ym,
                    $info['championship_id'],
                    $info['start_id'],
                    $info['end_id'],
                    $info['champ_created'] ? 'yes' : 'no',
                    $info['games_inserted']
                ), 'green');
            }

            CLI::write('Parole aggiornate: ' . $result['words_updated'], 'green');
        } catch (\Throwable $e) {
            log_message('error', 'gwordle:daily-sync failed: {msg}', ['msg' => $e->getMessage()]);
            CLI::error('Errore: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
