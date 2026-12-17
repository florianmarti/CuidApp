<?php

namespace App\Console\Commands;

use App\Mail\RecordatorioPagoMail;
use App\Models\Cargo;
use App\Models\Notification;
use App\Models\RecordatorioPago;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Recordatorios de pago:
 * - previo: 3 días antes del vencimiento (o menos, si el adeudo se generó tarde).
 * - vencimiento: el día que vence o mientras siga en periodo de gracia.
 * - mora: una vez, al pasar los días de gracia.
 *
 * Cada tipo se manda una sola vez por adeudo (índice único cargo+tipo), así
 * que correr el comando dos veces el mismo día no duplica correos.
 */
class EnviarRecordatoriosPago extends Command
{
    protected $signature = 'cobros:recordatorios';

    protected $description = 'Envía recordatorios de pago (3 días antes, al vencer y en mora)';

    public function handle(): int
    {
        $hoy = now()->startOfDay();
        $enviados = 0;

        Cargo::query()
            ->where('estado', Cargo::PENDIENTE)
            ->whereDate('vence_el', '<=', $hoy->copy()->addDays(3))
            ->with(['plan', 'casa.vecinos', 'casa.zona'])
            ->each(function (Cargo $cargo) use ($hoy, &$enviados) {
                $tipo = $this->tipoQueToca($cargo, $hoy);

                if ($tipo === null || $cargo->casa->vecinos->isEmpty()) {
                    return;
                }

                $registro = RecordatorioPago::firstOrCreate(
                    ['cargo_id' => $cargo->id, 'tipo' => $tipo],
                    ['enviado_el' => now()],
                );

                if (! $registro->wasRecentlyCreated) {
                    return;
                }

                foreach ($cargo->casa->vecinos as $vecino) {
                    Mail::to($vecino->email)->send(new RecordatorioPagoMail($cargo, $tipo));
                    Notification::create([
                        'user_id' => $vecino->id,
                        'message' => RecordatorioPagoMail::resumen($cargo, $tipo),
                        'read' => false,
                        'data' => ['cargo_id' => $cargo->id],
                    ]);
                }

                $enviados++;
            });

        $this->info("Recordatorios enviados: {$enviados}");

        return self::SUCCESS;
    }

    private function tipoQueToca(Cargo $cargo, $hoy): ?string
    {
        $vence = $cargo->vence_el->copy()->startOfDay();
        $finGracia = $vence->copy()->addDays($cargo->plan?->dias_gracia ?? 0);

        if ($hoy->lt($vence)) {
            return RecordatorioPago::PREVIO;
        }

        if ($hoy->lte($finGracia)) {
            return RecordatorioPago::VENCIMIENTO;
        }

        return RecordatorioPago::MORA;
    }
}
