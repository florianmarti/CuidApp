<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoServicio;
use App\Models\Zona;
use App\Services\Asignaciones\AsignacionesDeGuardias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * El contrato de servicio con el cliente: predios, modalidad, fechas y cuota
 * (solo como dato; cobrar llega con la Fase 1). Terminarlo termina las
 * asignaciones de guardias de sus predios.
 */
class ContratosServicioController extends Controller
{
    public function create(Cliente $cliente): View
    {
        return view('admin.clientes.contrato', [
            'cliente' => $cliente,
            'contrato' => new ContratoServicio(['modalidad' => '24x24', 'inicio' => now(), 'estado' => 'activo']),
            'predios' => $this->predios(),
            'elegidos' => [],
        ]);
    }

    public function store(Request $request, Cliente $cliente): RedirectResponse
    {
        $datos = $this->validar($request);

        $contrato = DB::transaction(function () use ($cliente, $datos) {
            $contrato = $cliente->contratosServicio()->create(collect($datos)->except('zonas')->all() + ['estado' => 'activo']);
            $contrato->zonas()->sync($datos['zonas']);

            return $contrato;
        });

        return redirect()->route('admin.clientes.show', $cliente)
            ->with('status', 'Contrato de servicio guardado. Asigna los guardias de cada predio desde aquí.');
    }

    public function edit(ContratoServicio $contratoServicio): View|RedirectResponse
    {
        if ($contratoServicio->estado === 'terminado') {
            return redirect()->route('admin.clientes.show', $contratoServicio->cliente_id)->with('error', 'Un contrato terminado ya no se edita.');
        }

        return view('admin.clientes.contrato', [
            'cliente' => $contratoServicio->cliente,
            'contrato' => $contratoServicio,
            'predios' => $this->predios(),
            'elegidos' => $contratoServicio->zonas->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, ContratoServicio $contratoServicio): RedirectResponse
    {
        if ($contratoServicio->estado === 'terminado') {
            return redirect()->route('admin.clientes.show', $contratoServicio->cliente_id)->with('error', 'Un contrato terminado ya no se edita.');
        }

        $datos = $this->validar($request, $contratoServicio);

        DB::transaction(function () use ($contratoServicio, $datos) {
            $contratoServicio->update(collect($datos)->except('zonas')->all());
            $contratoServicio->zonas()->sync($datos['zonas']);
        });

        return redirect()->route('admin.clientes.show', $contratoServicio->cliente_id)->with('status', 'Contrato de servicio guardado.');
    }

    public function terminar(Request $request, ContratoServicio $contratoServicio, AsignacionesDeGuardias $asignaciones): RedirectResponse
    {
        if ($contratoServicio->estado === 'terminado') {
            return redirect()->route('admin.clientes.show', $contratoServicio->cliente_id)->with('error', 'Ese contrato ya está terminado.');
        }

        $datos = $request->validate([
            'motivo_fin' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motivo_fin.required' => 'Escribe el motivo. Queda en el historial.',
            'motivo_fin.min' => 'Escribe el motivo con un poco más de detalle.',
        ]);

        $admin = Auth::user();
        $motivo = 'Terminó el contrato del cliente: '.$datos['motivo_fin'];
        $terminadas = 0;
        $canceladas = 0;

        $contratoServicio->load('zonas');
        foreach ($contratoServicio->zonas as $zona) {
            // Si el predio sigue en otro contrato vigente del cliente o de otro, sus guardias siguen.
            $otroVigente = $zona->contratosServicio()->vigentes()->where('contratos_servicio.id', '!=', $contratoServicio->id)->exists();
            if ($otroVigente) {
                continue;
            }

            Contrato::where('zona_id', $zona->id)->whereIn('status', ['active', 'offered', 'pending'])->get()
                ->each(function (Contrato $c) use ($asignaciones, $admin, $motivo, &$terminadas, &$canceladas) {
                    if ($c->status === 'active') {
                        $asignaciones->terminar($c, $admin, $motivo);
                        $terminadas++;
                    } elseif ($asignaciones->cancelar($c, $admin, avisarDueno: false)) {
                        $canceladas++;
                    }
                });
        }

        $contratoServicio->forceFill([
            'estado' => 'terminado',
            'fin' => now()->toDateString(),
            'motivo_fin' => $datos['motivo_fin'],
            'terminado_por_id' => $admin->id,
        ])->save();

        $extra = $terminadas || $canceladas
            ? " Se terminaron {$terminadas} asignación(es) de guardias y se cancelaron {$canceladas} oferta(s) o solicitud(es)."
            : '';

        return redirect()->route('admin.clientes.show', $contratoServicio->cliente_id)->with('status', 'Contrato terminado.'.$extra);
    }

    private function validar(Request $request, ?ContratoServicio $actual = null): array
    {
        $validador = validator($request->all(), [
            'modalidad' => ['required', 'in:'.implode(',', array_keys(ContratoServicio::MODALIDADES))],
            'inicio' => ['required', 'date'],
            'fin' => ['nullable', 'date', 'after:inicio'],
            'cuota_mensual' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'estado' => [$actual ? 'required' : 'nullable', 'in:activo,pausado'],
            'zonas' => ['required', 'array', 'min:1'],
            'zonas.*' => ['integer', 'exists:zonas,id'],
        ], [
            'zonas.required' => 'Elige al menos un predio.',
            'fin.after' => 'La fecha de fin debe ser después del inicio.',
            'cuota_mensual.numeric' => 'Escribe la cuota solo con números.',
        ]);

        $validador->after(function (Validator $v) use ($request, $actual) {
            $ocupados = Zona::whereIn('id', (array) $request->input('zonas', []))
                ->whereHas('contratosServicio', fn ($q) => $q->vigentes()->when($actual, fn ($q) => $q->where('contratos_servicio.id', '!=', $actual->id)))
                ->pluck('name');

            if ($ocupados->isNotEmpty()) {
                $v->errors()->add('zonas', 'Ya están en otro contrato vigente: '.$ocupados->join(', ').'. Termina ese contrato primero.');
            }
        });

        $datos = $validador->validate();
        if (! $actual) {
            unset($datos['estado']);
        }

        return $datos;
    }

    private function predios()
    {
        return Zona::with(['user', 'contratosServicio' => fn ($q) => $q->vigentes()->with('cliente')])->orderBy('name')->get();
    }
}
