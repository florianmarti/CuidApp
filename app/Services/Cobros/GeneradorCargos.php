<?php

namespace App\Services\Cobros;

use App\Models\Casa;
use App\Models\Plan;
use App\Models\Zona;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Crea el adeudo del mes para cada casa activa de las zonas con plan activo.
 *
 * Es "idempotente": correrlo dos veces el mismo mes no duplica nada, porque
 * usamos firstOrCreate y además la tabla tiene un índice único (casa, periodo).
 */
class GeneradorCargos
{
    /**
     * @return int cuántos cargos nuevos se crearon
     */
    public function generar(CarbonInterface $hoy, ?Zona $soloZona = null): int
    {
        $creados = 0;

        $planes = Plan::query()
            ->where('activo', true)
            ->when($soloZona, fn ($q) => $q->where('zona_id', $soloZona->id))
            ->with('zona')
            ->get();

        foreach ($planes as $plan) {
            $creados += $this->generarParaPlan($plan, $hoy);
        }

        return $creados;
    }

    private function generarParaPlan(Plan $plan, CarbonInterface $hoy): int
    {
        $periodo = $hoy->format('Y-m');
        $venceEl = Carbon::create($hoy->year, $hoy->month, min($plan->dia_limite_pago, 28));
        $creados = 0;

        Casa::query()
            ->where('zona_id', $plan->zona_id)
            ->where('activa', true)
            ->each(function (Casa $casa) use ($plan, $periodo, $venceEl, &$creados) {
                // Se crea desde la relación para que casa_id lo ponga Laravel
                // (no está en $fillable, así nadie lo puede mandar desde un formulario).
                $cargo = $casa->cargos()->firstOrCreate(
                    ['periodo' => $periodo],
                    [
                        'plan_id' => $plan->id,
                        'concepto' => 'Vigilancia '.$this->nombreMes($venceEl),
                        'monto_centavos' => $plan->cuota_centavos,
                        'vence_el' => $venceEl->toDateString(),
                    ]
                );

                if ($cargo->wasRecentlyCreated) {
                    $creados++;
                }
            });

        return $creados;
    }

    private function nombreMes(CarbonInterface $fecha): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
            'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

        return $meses[$fecha->month - 1].' '.$fecha->year;
    }
}
