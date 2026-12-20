<?php

namespace App\Services\Asignaciones;

use App\Models\Contrato;
use App\Models\Incidente;
use App\Models\Notification;
use App\Models\Rondin;
use App\Models\Turno;
use App\Models\User;
use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Support\Facades\DB;

/**
 * Terminar o cancelar la asignación de un guardia a un predio. Lo usan la
 * página Guardias asignados y el contrato de servicio del cliente.
 */
class AsignacionesDeGuardias
{
    public function __construct(private ControlDeTurnos $turnos) {}

    /** Una asignación activa termina hoy: cierra su turno abierto y avisa al guardia y al dueño. */
    public function terminar(Contrato $contrato, User $admin, string $motivo): void
    {
        if ($contrato->status !== 'active') {
            return;
        }

        DB::transaction(function () use ($contrato, $admin, $motivo) {
            Turno::abiertos()->where('contrato_id', $contrato->id)->with('zona', 'vigilador')->get()
                ->each(fn (Turno $t) => $this->turnos->cerrarPorAdmin($t, $admin, 'Asignación terminada: '.$motivo));

            $contrato->forceFill([
                'status' => 'finished',
                'end_date' => now(),
                'is_working' => false,
                'motivo_fin' => $motivo,
                'terminado_por_id' => $admin->id,
            ])->save();
        });

        $contrato->loadMissing('zona', 'vigilador');
        $predio = $contrato->zona?->name;

        if ($contrato->vigilador_id) {
            Notification::create([
                'user_id' => $contrato->vigilador_id,
                'contrato_id' => $contrato->id,
                'message' => "Tu asignación en {$predio} terminó hoy. Motivo: {$motivo}",
                'read' => false,
            ]);
        }

        $dueno = $contrato->zona?->user_id;
        if ($dueno && $dueno !== $admin->id) {
            Notification::create([
                'user_id' => $dueno,
                'contrato_id' => $contrato->id,
                'message' => ($contrato->vigilador?->name ?? 'El guardia')." ya no cuida {$predio}.",
                'read' => false,
            ]);
        }
    }

    /** ¿La asignación ya tiene turnos, rondines o incidentes? Entonces no se borra. */
    public function tieneHistorial(Contrato $contrato): bool
    {
        return Turno::where('contrato_id', $contrato->id)->exists()
            || Rondin::where('contrato_id', $contrato->id)->exists()
            || Incidente::where('contrato_id', $contrato->id)->exists();
    }

    /**
     * Borra una oferta o solicitud que nadie aceptó y avisa a quien
     * corresponde. Devuelve false si no se puede borrar.
     */
    public function cancelar(Contrato $contrato, User $admin, bool $avisarDueno = true): bool
    {
        if (! $contrato->sePuedeBorrar() || $this->tieneHistorial($contrato)) {
            return false;
        }

        $zona = $contrato->zona;
        $guardiaId = $contrato->status === 'offered' ? $contrato->vigilador_id : null;
        $eraSolicitud = $contrato->status === 'pending';

        DB::transaction(function () use ($contrato) {
            Notification::where('contrato_id', $contrato->id)->delete();
            $contrato->delete();
        });

        if ($guardiaId) {
            Notification::create(['user_id' => $guardiaId, 'message' => "La oferta para cuidar {$zona?->name} se canceló.", 'read' => false]);
        }
        if ($avisarDueno && $eraSolicitud && $zona?->user_id && $zona->user_id !== $admin->id) {
            Notification::create([
                'user_id' => $zona->user_id,
                'message' => "El administrador cerró tu solicitud de guardia para {$zona->name}. Si la necesitas, puedes pedirla de nuevo.",
                'read' => false,
            ]);
        }

        return true;
    }
}
