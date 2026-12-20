<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Relevo;
use App\Models\Turno;
use App\Models\Zona;
use App\Services\Turnos\ControlDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Lo que el admin ve y hace con los turnos: el estado en vivo de cada
 * predio, la lista de relevos con su retraso, el balance del mes, cerrar un
 * turno con motivo y cambiar la hora de relevo de un predio.
 */
class TurnosController extends Controller
{
    /** Fragmento "Turnos ahora": el panel lo vuelve a pedir cada 60 segundos. */
    public function ahora()
    {
        return view('admin.turnos._filas');
    }

    public function relevos(Request $request, ControlDeTurnos $turnos)
    {
        $tz = config('cuidapp.zona_horaria');
        $mes = $request->filled('mes') && preg_match('/^\d{4}-\d{2}$/', $request->input('mes'))
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->input('mes').'-01', $tz)->startOfDay()
            : CarbonImmutable::now($tz)->startOfMonth();

        $relevos = Relevo::hechos()
            ->whereBetween('realizado_en', [$mes->startOfMonth()->utc(), $mes->endOfMonth()->utc()])
            ->with('zona', 'saliente', 'entrante', 'autorizadoPor', 'reportePor')
            ->orderByDesc('realizado_en')
            ->get();

        return view('admin.relevos', [
            'mes' => $mes,
            'relevos' => $relevos,
            'balance' => $turnos->balanceDelMes($mes),
            'cerrados' => Turno::where('motivo_fin', 'admin')
                ->whereBetween('fin_en', [$mes->startOfMonth()->utc(), $mes->endOfMonth()->utc()])
                ->with('zona', 'vigilador')->orderByDesc('fin_en')->get(),
        ]);
    }

    public function cerrar(Request $request, Turno $turno, ControlDeTurnos $turnos)
    {
        $datos = $request->validate(
            ['nota' => ['required', 'string', 'min:3', 'max:500']],
            ['nota.required' => 'Escribe el motivo para cerrar el turno.']
        );

        if (! $turno->abierto()) {
            return back()->with('error', 'Ese turno ya estaba cerrado.');
        }

        $turnos->cerrarPorAdmin($turno->load('zona', 'vigilador'), $request->user(), $datos['nota']);

        return back()->with('status', "Turno de {$turno->vigilador?->name} cerrado.");
    }

    public function autorizar(Request $request, Relevo $relevo, ControlDeTurnos $turnos)
    {
        $datos = $request->validate(
            ['nota' => ['required', 'string', 'min:3', 'max:500']],
            ['nota.required' => 'Escribe una nota para autorizar la entrega.']
        );

        if (! in_array($relevo->estado, ['rechazado', 'pide_autorizacion'], true)) {
            return back()->with('error', 'Esa entrega ya no espera tu decisión.');
        }

        $turnos->autorizarEntrega($relevo->load('zona'), $request->user(), $datos['nota']);

        return back()->with('status', 'Entrega autorizada.');
    }

    public function pedirReporte(Request $request, Relevo $relevo, ControlDeTurnos $turnos)
    {
        $datos = $request->validate(['nota' => ['nullable', 'string', 'max:500']]);

        if ($relevo->estado !== 'rechazado') {
            return back()->with('error', 'Esa entrega ya no espera tu decisión.');
        }

        $turnos->pedirOtroReporte($relevo->load('zona', 'turnoSaliente'), $request->user(), $datos['nota'] ?? null);

        return back()->with('status', 'Le pediste otro reporte al guardia que sale.');
    }

    public function balance(Request $request, Relevo $relevo, ControlDeTurnos $turnos)
    {
        $cuenta = $request->boolean('cuenta');
        $turnos->contarEnBalance($relevo, $cuenta);

        return back()->with('status', $cuenta ? 'El relevo ya cuenta en el balance.' : 'El relevo ya no cuenta en el balance.');
    }

    public function horaRelevo(Request $request, Zona $zona)
    {
        $datos = $request->validate(
            ['hora_relevo' => ['required', 'date_format:H:i']],
            ['hora_relevo.date_format' => 'Escribe la hora como 07:00.']
        );

        $zona->update(['hora_relevo' => $datos['hora_relevo']]);

        return back()->with('status', "Hora de relevo de {$zona->name}: {$datos['hora_relevo']}. Aplica a los turnos que empiecen desde ahora.");
    }
}
