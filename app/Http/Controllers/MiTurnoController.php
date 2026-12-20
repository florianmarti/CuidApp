<?php

namespace App\Http\Controllers;

use App\Models\Incidente;
use App\Models\PuntoControl;
use App\Models\Relevo;
use App\Models\Rondin;
use App\Models\Turno;
use App\Services\Rondines\RegistradorIncidentes;
use App\Services\Rondines\RegistradorRondines;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pantalla "Mi turno" del vigilador y los dos envíos que hace desde ahí:
 * registrar un rondín y reportar un incidente.
 *
 * El navegador manda ubicación y foto, pero quien decide es el servidor:
 * la hora que vale es la del servidor y la distancia se recalcula aquí.
 */
class MiTurnoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'vigilador', 403);

        $faltantes = $user->faltantesDelExpediente();
        $contratos = $user->contratosVigentes();

        $zonas = $contratos->map(function ($contrato) use ($user) {
            $puntos = PuntoControl::where('zona_id', $contrato->zona_id)->where('activo', true)->orderBy('nombre')->get();
            $ultimos = Rondin::where('vigilador_id', $user->id)
                ->whereIn('punto_control_id', $puntos->pluck('id'))
                ->selectRaw('punto_control_id, max(registrado_en) as ultimo')
                ->groupBy('punto_control_id')
                ->pluck('ultimo', 'punto_control_id');

            // Quién está en la zona ahora y si hay un relevo en curso.
            $abierto = Turno::abiertos()->where('zona_id', $contrato->zona_id)->with('vigilador')->first();
            $relevo = $abierto
                ? Relevo::enCurso()->where('turno_saliente_id', $abierto->id)->with('entrante', 'saliente')->first()
                : null;

            return [
                'contrato' => $contrato,
                'zona' => $contrato->zona,
                'abierto' => $abierto,
                'enZona' => $abierto && (int) $abierto->vigilador_id === (int) $user->id,
                'relevo' => $relevo,
                'urlLlegada' => route('mi-turno.llegada', $contrato),
                'puntos' => $puntos->map(fn (PuntoControl $p) => [
                    'id' => $p->id,
                    'nombre' => $p->nombre,
                    'lat' => $p->latitud,
                    'lng' => $p->longitud,
                    'radio' => $p->radio_metros,
                    'maximo' => $p->distanciaMaximaAceptada(),
                    'frecuencia' => $p->frecuencia_minutos,
                    'ultimo' => isset($ultimos[$p->id])
                        ? \Carbon\Carbon::parse($ultimos[$p->id])->setTimezone(config('cuidapp.zona_horaria'))->format('H:i')
                        : null,
                    'url' => route('mi-turno.rondines.store', $p),
                ])->values(),
            ];
        });

        return view('mi-turno.index', [
            'faltantes' => $faltantes,
            'zonas' => $zonas,
            'tiposIncidente' => Incidente::TIPOS,
            'precisionMax' => (int) config('cuidapp.rondines.precision_max_m'),
            'minutosSinReporte' => (int) config('cuidapp.turnos.minutos_sin_reporte'),
        ]);
    }

    public function storeRondin(Request $request, PuntoControl $punto, RegistradorRondines $registrador): JsonResponse|RedirectResponse
    {
        Gate::authorize('registrarRondin', $punto);

        // Los rondines solo cuentan con el turno abierto en ese predio.
        $enTurno = Turno::abiertos()
            ->where('vigilador_id', $request->user()->id)
            ->where('zona_id', $punto->zona_id)
            ->exists();
        if (! $enTurno) {
            throw ValidationException::withMessages([
                'turno' => 'Primero marca tu entrada (o tu llegada para el relevo) en Mi turno.',
            ]);
        }

        $datos = $request->validate($this->reglasUbicacion(obligatoria: true) + [
            'foto' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ], $this->mensajes());

        $rondin = $registrador->registrar(
            $request->user(),
            $request->user()->contratoVigenteEn($punto->zona_id),
            $punto,
            (float) $datos['latitud'],
            (float) $datos['longitud'],
            (float) $datos['precision'],
            $request->file('foto'),
        );

        $hora = $rondin->registrado_en->setTimezone(config('cuidapp.zona_horaria'))->format('H:i');

        return $this->responder($request, "Rondín registrado en {$punto->nombre} a las {$hora}. Listo, no tienes que llenar nada más.", ['hora' => $hora]);
    }

    public function storeIncidente(Request $request, RegistradorIncidentes $registrador): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $datos = $request->validate($this->reglasUbicacion(obligatoria: false) + [
            'zona_id' => ['required', 'integer'],
            'tipo' => ['required', Rule::in(array_keys(Incidente::TIPOS))],
            'nota' => ['nullable', 'string', 'max:1000'],
            'foto' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ], $this->mensajes());

        // Mismas condiciones que un rondín: guardia en regla y con contrato
        // vigente en ese predio. Si no, 403.
        $contrato = $user->contratoVigenteEn((int) $datos['zona_id']);
        abort_unless($user->puedeHacerRondines() && $contrato, 403);

        $registrador->registrar(
            $user,
            $contrato,
            $datos['tipo'],
            $datos['nota'] ?? null,
            isset($datos['latitud']) ? (float) $datos['latitud'] : null,
            isset($datos['longitud']) ? (float) $datos['longitud'] : null,
            isset($datos['precision']) ? (float) $datos['precision'] : null,
            $request->file('foto'),
        );

        return $this->responder($request, 'Incidente enviado. El administrador ya recibió el aviso. Si hay peligro, llama al 911.');
    }

    private function reglasUbicacion(bool $obligatoria): array
    {
        $requerido = $obligatoria ? 'required' : 'nullable';

        return [
            'latitud' => [$requerido, 'numeric', 'between:-90,90'],
            'longitud' => [$requerido, 'numeric', 'between:-180,180'],
            'precision' => [$requerido, 'numeric', 'min:0', 'max:100000'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'latitud.required' => 'No tenemos tu ubicación. Activa el GPS y permite la ubicación para CuidApp.',
            'foto.required' => 'Falta la foto. Tómala en el momento.',
            'foto.image' => 'El archivo no es una foto.',
            'foto.max' => 'La foto pesa demasiado. Tómala de nuevo.',
        ];
    }

    /** El formulario funciona con JavaScript (fetch) y sin él (envío normal). */
    private function responder(Request $request, string $mensaje, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mensaje' => $mensaje] + $extra, 201);
        }

        return redirect()->route('mi-turno')->with('status', $mensaje);
    }
}
