<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Los dos toques del guardia en Mi turno:
 * - "Marcar entrada" / "Llegué para el relevo" (mismo envío: el servidor
 *   decide si es una primera entrada o un relevo).
 * - "Entregar turno" (el saliente confirma el relevo).
 * No existe un envío para que el guardia cierre su propio turno.
 */
class TurnoController extends Controller
{
    public function llegada(Request $request, Contrato $contrato, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->puedeHacerRondines()
            && (int) $contrato->vigilador_id === (int) $user->id
            && $user->contratoVigenteEn($contrato->zona_id)?->is($contrato),
            403
        );

        $datos = $request->validate($this->reglas(), $this->mensajes());
        $resultado = $turnos->marcarLlegada($user, $contrato, (float) $datos['latitud'], (float) $datos['longitud'], (float) $datos['precision']);

        return $this->responder($request, $resultado['mensaje']);
    }

    public function entregar(Request $request, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'vigilador', 403);

        $datos = $request->validate($this->reglas(), $this->mensajes());
        $mensaje = $turnos->entregarTurno($request->user(), (float) $datos['latitud'], (float) $datos['longitud'], (float) $datos['precision']);

        return $this->responder($request, $mensaje);
    }

    private function reglas(): array
    {
        return [
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'precision' => ['required', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    private function mensajes(): array
    {
        return ['latitud.required' => 'No tenemos tu ubicación. Activa el GPS y permite la ubicación para CuidApp.'];
    }

    private function responder(Request $request, string $mensaje): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mensaje' => $mensaje], 201);
        }

        return redirect()->route('mi-turno')->with('status', $mensaje);
    }
}
