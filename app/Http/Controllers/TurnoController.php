<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Relevo;
use App\Services\Rondines\FotoEvidencia;
use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Los dos toques del guardia en Mi turno:
 * - "Marcar entrada" / "Llegué para el relevo" (mismo envío: el servidor
 *   decide si es una primera entrada o un relevo).
 * - "Entregar turno" (el que sale entrega su reporte de novedades).
 * - "Acepto la entrega" / "No acepto" (el que entra decide).
 * - "Recibir sin reporte" (el que sale no entregó; decide el admin).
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

    /** El que sale entrega su reporte de novedades. */
    public function entregar(Request $request, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'vigilador', 403);

        $datos = $request->validate($this->reglas() + $this->reglasReporte(), $this->mensajes());
        $mensaje = $turnos->entregarTurno($request->user(), (float) $datos['latitud'], (float) $datos['longitud'], (float) $datos['precision'], $this->reporte($request, $datos));

        return $this->responder($request, $mensaje);
    }

    /** El que entra acepta la entrega: el turno pasa a él. */
    public function aceptar(Request $request, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'vigilador', 403);

        $datos = $request->validate($this->reglas(), $this->mensajes());
        $mensaje = $turnos->aceptarEntrega($request->user(), (float) $datos['latitud'], (float) $datos['longitud'], (float) $datos['precision']);

        return $this->responder($request, $mensaje);
    }

    /** El que entra no acepta la entrega: decide el admin. */
    public function rechazar(Request $request, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'vigilador', 403);

        $datos = $request->validate(
            ['motivo' => ['required', 'string', 'min:3', 'max:1000']],
            ['motivo.required' => 'Escribe por qué no aceptas la entrega.']
        );

        return $this->responder($request, $turnos->rechazarEntrega($request->user(), $datos['motivo']));
    }

    /** El que entra recibe sin reporte del que sale y pide autorización al admin. */
    public function sinReporte(Request $request, ControlDeTurnos $turnos): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'vigilador', 403);

        $datos = $request->validate($this->reglas() + $this->reglasReporte(), $this->mensajes());
        $mensaje = $turnos->recibirSinReporte($request->user(), (float) $datos['latitud'], (float) $datos['longitud'], (float) $datos['precision'], $this->reporte($request, $datos));

        return $this->responder($request, $mensaje);
    }

    /** Foto del reporte de entrega: la ven el admin y los dos guardias del relevo. */
    public function foto(Request $request, Relevo $relevo)
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'admin' || in_array((int) $user->id, [(int) $relevo->saliente_id, (int) $relevo->entrante_id], true),
            403
        );

        $ruta = $request->query('version') === 'original' && $user->role === 'admin'
            ? $relevo->reporte_foto_original_path
            : $relevo->reporte_foto_path;
        $disco = Storage::disk(FotoEvidencia::DISCO);
        abort_unless($ruta && $disco->exists($ruta), 404);

        return $disco->response($ruta, null, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function reglasReporte(): array
    {
        return [
            'con_novedades' => ['required', 'boolean'],
            'texto' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ];
    }

    /** @return array{con_novedades: bool, texto: ?string, foto: ?\Illuminate\Http\UploadedFile} */
    private function reporte(Request $request, array $datos): array
    {
        return [
            'con_novedades' => (bool) $datos['con_novedades'],
            'texto' => $datos['texto'] ?? null,
            'foto' => $request->file('foto'),
        ];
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
        return [
            'latitud.required' => 'No tenemos tu ubicación. Activa el GPS y permite la ubicación para CuidApp.',
            'con_novedades.required' => 'Marca si hay novedades o no.',
            'foto.image' => 'El archivo no es una foto.',
            'foto.max' => 'La foto pesa demasiado. Tómala de nuevo.',
        ];
    }

    private function responder(Request $request, string $mensaje): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mensaje' => $mensaje], 201);
        }

        return redirect()->route('mi-turno')->with('status', $mensaje);
    }
}
