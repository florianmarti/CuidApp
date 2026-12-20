<?php

namespace App\Console\Commands;

use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Console\Command;

/**
 * Corre cada minuto (cron del hosting):
 * - completa los relevos que el saliente no confirmó a tiempo, y
 * - avisa al admin y al dueño cuando el relevo no llega (15 min y 2 h).
 */
class RevisarTurnos extends Command
{
    protected $signature = 'turnos:revisar';

    protected $description = 'Completa relevos sin confirmar y avisa cuando un relevo no llega';

    public function handle(ControlDeTurnos $turnos): int
    {
        $r = $turnos->revisar();
        $this->info("Relevos sin confirmar completados: {$r['relevos_sin_confirmar']}. Avisos de retraso: {$r['avisos']}.");

        return self::SUCCESS;
    }
}
