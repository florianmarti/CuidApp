<?php

namespace Database\Seeders;

use App\Services\Rondines\EstampadorFotos;
use Illuminate\Database\Seeder;

/**
 * Agrega el guardia de relevo (Pedro López, 24x24) al predio de
 * demostración que ya existe, y rehace su historial con turnos alternados.
 *
 * Uso (SERVIDOR):  php artisan db:seed --class=DemoRelevoSeeder --force
 * Muestra la contraseña del guardia nuevo UNA vez en la consola.
 */
class DemoRelevoSeeder extends Seeder
{
    public function run(EstampadorFotos $estampador): void
    {
        $demo = new DemoRondinesSeeder;
        if ($this->command) {
            $demo->setCommand($this->command);
        }
        $demo->agregarRelevo($estampador);
    }
}
