<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Casa;
use App\Models\Pago;
use App\Models\User;
use App\Models\Zona;
use App\Services\Cobros\GeneradorCargos;
use App\Services\Cobros\RegistradorPagos;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Panel de cobranza de una zona: plan, casas, adeudos y pagos manuales.
 * Lo usan el comité (quien registró la zona) y los admins.
 */
class CobranzaController extends Controller
{
    public function index(Request $request, Zona $zona)
    {
        Gate::authorize('gestionarCobranza', $zona);

        $periodo = $request->query('periodo', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            $periodo = now()->format('Y-m');
        }

        $casas = $zona->casas()
            ->with(['vecinos', 'cargos' => fn ($q) => $q->where('periodo', $periodo)->with(['plan', 'pagos'])])
            ->orderBy('calle')->orderBy('numero')
            ->get();

        $cargosDelMes = $casas->flatMap->cargos;
        $resumen = [
            'cobrado' => $cargosDelMes->sum(fn (Cargo $c) => $c->pagos->sum('monto_centavos')),
            'pendiente' => $cargosDelMes->where('estado', Cargo::PENDIENTE)
                ->sum(fn (Cargo $c) => $c->monto_centavos - $c->pagos->sum('monto_centavos')),
            'en_mora' => $cargosDelMes->filter(fn (Cargo $c) => $c->enMora())->count(),
            'casas' => $casas->where('activa', true)->count(),
        ];

        return view('cobranza.index', [
            'zona' => $zona,
            'plan' => $zona->plan,
            'casas' => $casas,
            'periodo' => $periodo,
            'resumen' => $resumen,
        ]);
    }

    public function guardarPlan(Request $request, Zona $zona)
    {
        Gate::authorize('gestionarCobranza', $zona);

        $datos = $request->validate([
            'cuota' => ['required', 'string', 'max:20'],
            'dia_limite_pago' => ['required', 'integer', 'between:1,28'],
            'dias_gracia' => ['required', 'integer', 'between:0,27'],
            'activo' => ['sometimes', 'boolean'],
        ], [
            'dia_limite_pago.between' => 'El día límite debe estar entre 1 y 28, para que exista en todos los meses.',
        ]);

        $cuota = Dinero::aCentavos($datos['cuota']);
        if ($cuota === null || $cuota < 1000) {
            return back()->withErrors(['cuota' => 'Escribe una cuota válida de al menos $10.00, por ejemplo 350 o 350.50.'])->withInput();
        }

        $zona->plan()->updateOrCreate([], [
            'cuota_centavos' => $cuota,
            'dia_limite_pago' => $datos['dia_limite_pago'],
            'dias_gracia' => $datos['dias_gracia'],
            'activo' => $request->boolean('activo', true),
        ]);

        return back()->with('success', 'Plan guardado. Los cambios aplican desde el próximo mes que se genere; los adeudos ya creados conservan su monto.');
    }

    public function agregarCasa(Request $request, Zona $zona)
    {
        Gate::authorize('gestionarCobranza', $zona);

        $datos = $request->validate([
            'calle' => ['required', 'string', 'max:120'],
            'numero' => ['required', 'string', 'max:20'],
            'interior' => ['nullable', 'string', 'max:20'],
            'referencia' => ['nullable', 'string', 'max:255'],
        ]);
        $datos['interior'] = trim($datos['interior'] ?? '');

        $existe = $zona->casas()
            ->where('calle', $datos['calle'])->where('numero', $datos['numero'])->where('interior', $datos['interior'])
            ->exists();
        if ($existe) {
            return back()->withErrors(['numero' => 'Esa casa ya está registrada en la zona.'])->withInput();
        }

        $zona->casas()->create($datos);

        return back()->with('success', 'Casa agregada.');
    }

    public function vincularVecino(Request $request, Zona $zona, Casa $casa)
    {
        Gate::authorize('gestionarCobranza', $zona);
        abort_unless((int) $casa->zona_id === (int) $zona->id, 404);

        $datos = $request->validate([
            'email' => ['required', 'email'],
            'es_titular' => ['sometimes', 'boolean'],
        ]);

        $vecino = User::where('email', $datos['email'])->first();
        if (! $vecino) {
            return back()->withErrors(['email' => 'No hay una cuenta con ese correo. Pídele al vecino que se registre primero.'])->withInput();
        }

        $esTitular = $request->boolean('es_titular') || $casa->vecinos()->doesntExist();
        if ($esTitular) {
            $casa->vecinos()->updateExistingPivot($casa->vecinos()->pluck('users.id')->all(), ['es_titular' => false]);
        }
        $casa->vecinos()->syncWithoutDetaching([$vecino->id => ['es_titular' => $esTitular]]);

        return back()->with('success', 'Vecino vinculado a '.$casa->direccion().'.');
    }

    public function generarCargos(Zona $zona, GeneradorCargos $generador)
    {
        Gate::authorize('gestionarCobranza', $zona);

        if (! $zona->plan?->activo) {
            return back()->withErrors(['plan' => 'Primero guarda un plan activo para la zona.']);
        }

        $creados = $generador->generar(now(), $zona);

        return back()->with('success', $creados > 0
            ? "Se generaron {$creados} adeudos de este mes."
            : 'Los adeudos de este mes ya estaban generados.');
    }

    public function registrarPago(Request $request, Zona $zona, Cargo $cargo, RegistradorPagos $registrador)
    {
        Gate::authorize('gestionarCobranza', $zona);
        abort_unless((int) $cargo->casa->zona_id === (int) $zona->id, 404);

        if (! $cargo->estaPendiente()) {
            return back()->withErrors(['pago' => 'Ese adeudo ya no está pendiente.']);
        }

        $datos = $request->validate([
            'monto' => ['required', 'string', 'max:20'],
            'metodo' => ['required', Rule::in(['efectivo', 'transferencia'])],
            'pagado_el' => ['required', 'date', 'before_or_equal:today'],
            'referencia' => ['nullable', 'string', 'max:120'],
            'notas' => ['nullable', 'string', 'max:500'],
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $monto = Dinero::aCentavos($datos['monto']);
        if ($monto === null || $monto < 1 || $monto > $cargo->restanteCentavos()) {
            return back()->withErrors(['monto' => 'El monto debe ser mayor a cero y no más de lo que falta por pagar ('.Dinero::formato($cargo->restanteCentavos()).').'])->withInput();
        }

        $registrador->registrarManual(
            $cargo,
            $request->user(),
            $monto,
            $datos['metodo'],
            Carbon::parse($datos['pagado_el']),
            $datos['referencia'] ?? null,
            $datos['notas'] ?? null,
            $request->file('comprobante'),
        );

        return back()->with('success', 'Pago registrado.');
    }

    public function cancelarCargo(Zona $zona, Cargo $cargo)
    {
        Gate::authorize('gestionarCobranza', $zona);
        abort_unless((int) $cargo->casa->zona_id === (int) $zona->id, 404);

        if (! $cargo->estaPendiente() || $cargo->pagos()->exists()) {
            return back()->withErrors(['pago' => 'Solo se puede cancelar un adeudo pendiente y sin pagos.']);
        }

        $cargo->forceFill(['estado' => Cargo::CANCELADO])->save();

        return back()->with('success', 'Adeudo cancelado.');
    }

    public function comprobante(Pago $pago)
    {
        Gate::authorize('verComprobante', $pago);
        abort_unless($pago->comprobante_path && Storage::disk(Pago::DISCO_COMPROBANTES)->exists($pago->comprobante_path), 404);

        return Storage::disk(Pago::DISCO_COMPROBANTES)->response($pago->comprobante_path, null, [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
