<?php

namespace App\Console\Commands;

use App\Models\Contrato;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Cierra los contratos activos cuya fecha de fin ya pasó.
 *
 * Antes los marcaba como "rejected" (rechazado), lo que mezclaba contratos
 * cumplidos con ofertas rechazadas. Ahora quedan como "finished". Había además
 * un comando duplicado (contracts:finalize) que nadie programaba; se eliminó.
 */
class CompleteExpiredContracts extends Command
{
    protected $signature = 'contracts:complete-expired';

    protected $description = 'Marca como finalizados los contratos activos cuya fecha de fin ya pasó';

    public function handle(): int
    {
        $expired = Contrato::with('zona')
            ->where('status', 'active')
            ->where('end_date', '<', Carbon::today())
            ->get();

        foreach ($expired as $contrato) {
            $contrato->update(['status' => 'finished', 'is_working' => false]);

            $zonaNombre = $contrato->zona?->name ?? 'sin zona';
            $fin = $contrato->end_date->toDateString();

            Notification::notifyAdmins(
                "El contrato de la zona {$zonaNombre} (Turno: {$contrato->type}) terminó el {$fin} y quedó como finalizado.",
                ['contrato_id' => $contrato->id]
            );

            if ($contrato->zona?->user_id) {
                Notification::create([
                    'user_id' => $contrato->zona->user_id,
                    'contrato_id' => $contrato->id,
                    'message' => "El contrato de vigilancia de tu zona {$zonaNombre} terminó el {$fin}. Si quieres seguir con el servicio, pide un vigilador de nuevo.",
                    'read' => false,
                ]);
            }

            $this->info("Contrato {$contrato->id} finalizado.");
        }

        $this->info($expired->isEmpty()
            ? 'No hay contratos vencidos.'
            : "Se finalizaron {$expired->count()} contratos vencidos.");

        return self::SUCCESS;
    }
}
