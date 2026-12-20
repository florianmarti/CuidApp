<?php

namespace App\Console\Commands;

use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Console\Command;

/**
 * Corre cada minuto (cron del hosting):
 * - avisa cuando el relevo llegó y no hay reporte de entrega (15 min), y
 * - avisa al admin y al dueño cuando el relevo no llega (15 min y 2 h).
 * No cambia turnos por su cuenta: el turno pasa con la aceptación o el admin.
 */
class RevisarTurnos extends Command
{
    protected $signature = 'turnos:revisar';

    protected $description = 'Avisa de relevos sin reporte y de relevos que no llegan';

    public function handle(ControlDeTurnos $turnos): int
    {
        $r = $turnos->revisar();
        $this->info("Avisos de relevo sin reporte: {$r['sin_reporte']}. Avisos de retraso: {$r['avisos']}.");

        return self::SUCCESS;
    }
}
