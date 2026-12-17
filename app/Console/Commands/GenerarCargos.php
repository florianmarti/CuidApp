<?php

namespace App\Console\Commands;

use App\Services\Cobros\GeneradorCargos;
use Illuminate\Console\Command;

class GenerarCargos extends Command
{
    protected $signature = 'cobros:generar-cargos';

    protected $description = 'Crea el adeudo del mes para cada casa activa (no duplica si ya existe)';

    public function handle(GeneradorCargos $generador): int
    {
        $creados = $generador->generar(now());
        $this->info("Adeudos nuevos: {$creados}");

        return self::SUCCESS;
    }
}
