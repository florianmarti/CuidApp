<?php

namespace Tests\Concerns;

use App\Models\Cargo;
use App\Models\Casa;
use App\Models\Plan;
use App\Models\User;
use App\Models\Zona;

trait CreaCobranza
{
    protected function crearZonaConPlan(?User $comite = null, int $cuota = 35000): Zona
    {
        $comite ??= User::factory()->create();
        $zona = Zona::create(['name' => 'Privada Las Flores', 'user_id' => $comite->id]);
        $zona->plan()->create([
            'cuota_centavos' => $cuota,
            'dia_limite_pago' => 10,
            'dias_gracia' => 5,
            'activo' => true,
        ]);

        return $zona->fresh('plan');
    }

    protected function crearCasa(Zona $zona, ?User $vecino = null, string $numero = '12'): Casa
    {
        $casa = $zona->casas()->create(['calle' => 'Calle Fresno', 'numero' => $numero]);

        if ($vecino) {
            $casa->vecinos()->attach($vecino->id, ['es_titular' => true]);
        }

        return $casa;
    }

    protected function crearCargo(Casa $casa, string $periodo = '2027-01', int $monto = 35000, string $vence = '2027-01-10'): Cargo
    {
        $cargo = new Cargo([
            'plan_id' => $casa->zona->plan?->id,
            'periodo' => $periodo,
            'concepto' => 'Vigilancia enero 2027',
            'monto_centavos' => $monto,
            'vence_el' => $vence,
        ]);
        $cargo->casa_id = $casa->id;
        $cargo->save();

        return $cargo->fresh();
    }
}
