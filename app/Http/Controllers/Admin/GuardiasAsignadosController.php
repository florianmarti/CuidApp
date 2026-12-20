<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Incidente;
use App\Models\Notification;
use App\Models\Rondin;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use App\Services\Turnos\ControlDeTurnos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "Guardias asignados": qué guardia cuida qué predio, con qué turno y hasta
 * cuándo. En la base se llama contrato, pero no es el contrato con el cliente
 * (ese llega en la parte de Clientes).
 */
class GuardiasAsignadosController extends Controller
{
    public function index(): View
    {
        $contratos = Contrato::with('zona.user', 'vigilador', 'terminadoPor')->latest('updated_at')->get()->groupBy('status');

        return view('admin.contratos', [
            'contratosPendientes' => $contratos['pending'] ?? collect(),
            'contratosOfertados' => $contratos['offered'] ?? collect(),
            'contratosActivos' => $contratos['active'] ?? collect(),
            'contratosFinalizados' => $contratos['finished'] ?? collect(),
            'contratosRechazados' => $contratos['rejected'] ?? collect(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.contratos.crear', [
            'predios' => Zona::with('user')->withCount(['contratos as activos_count' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get(),
            'vigiladores' => $this->guardiasDisponibles(),
            'zonaElegida' => (int) $request->query('zona'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'zona_id' => ['required', 'integer', 'exists:zonas,id'],
            'vigilador_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', 'in:'.implode(',', array_keys(Contrato::TIPOS))],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], $this->mensajes());

        $zona = Zona::findOrFail($datos['zona_id']);
        $guardia = User::findOrFail($datos['vigilador_id']);

        if (! $guardia->canReceiveOffers()) {
            return back()->withInput()->with('error', 'Ese guardia no puede recibir asignaciones: debe estar activo y tener al menos un documento aprobado.');
        }
        if ($guardia->contratos()->where('status', 'active')->exists()) {
            return back()->withInput()->with('error', "{$guardia->name} ya cuida otro predio. Termina esa asignación antes de darle otra.");
        }
        if ($zona->contratos()->where('status', 'active')->count() >= 2) {
            return back()->withInput()->with('error', "{$zona->name} ya tiene sus dos guardias. Termina una asignación antes de agregar otra.");
        }

        // Si el dueño ya había pedido guardia, se usa esa solicitud en lugar de crear otra.
        $contrato = $zona->contratos()->whereIn('status', ['pending', 'offered'])->first() ?? new Contrato(['zona_id' => $zona->id]);
        $anterior = $contrato->exists && $contrato->vigilador_id !== $guardia->id ? $contrato->vigilador_id : null;

        $contrato->fill([
            'vigilador_id' => $guardia->id,
            'type' => $datos['type'],
            'start_date' => $datos['start_date'],
            'end_date' => $datos['end_date'],
            'status' => 'offered',
            'is_working' => false,
        ])->save();

        if ($anterior) {
            // La oferta que tenía otro guardia sin contestar deja de valer para él.
            Notification::where('contrato_id', $contrato->id)->where('user_id', $anterior)->delete();
        }

        Notification::create([
            'user_id' => $guardia->id,
            'contrato_id' => $contrato->id,
            'message' => "Te ofrecieron cuidar {$zona->name} (turno {$contrato->type}) del {$contrato->start_date->format('d/m/Y')} al {$contrato->end_date->format('d/m/Y')}. Acepta o rechaza en tu panel.",
            'read' => false,
        ]);

        return redirect()->route('admin.contratos')
            ->with('status', "Le ofrecimos {$zona->name} a {$guardia->name}. Queda asignado cuando acepte en su panel.");
    }

    public function edit(Contrato $contrato): View|RedirectResponse
    {
        if (! $contrato->sePuedeEditar()) {
            return redirect()->route('admin.contratos')->with('error', 'Solo se editan ofertas y asignaciones activas.');
        }

        $contrato->load('zona.user', 'vigilador');

        return view('admin.contratos.editar', [
            'contrato' => $contrato,
            'turnoAbierto' => Turno::abiertos()->where('contrato_id', $contrato->id)->first(),
        ]);
    }

    public function update(Request $request, Contrato $contrato): RedirectResponse
    {
        if (! $contrato->sePuedeEditar()) {
            return redirect()->route('admin.contratos')->with('error', 'Solo se editan ofertas y asignaciones activas.');
        }

        $activo = $contrato->status === 'active';

        $reglas = [
            'type' => ['required', 'in:'.implode(',', array_keys(Contrato::TIPOS))],
            'end_date' => ['required', 'date', 'after_or_equal:today'],
        ];
        // Una asignación activa ya empezó: su inicio queda como está.
        if (! $activo) {
            $reglas['start_date'] = ['required', 'date', 'after_or_equal:today'];
            $reglas['end_date'][] = 'after:start_date';
        }

        $datos = $request->validate($reglas, $this->mensajes());

        if ($activo && $contrato->start_date && now()->parse($datos['end_date'])->lt($contrato->start_date->copy()->startOfDay())) {
            return back()->withInput()->withErrors(['end_date' => 'La fecha de fin no puede ser antes del inicio.']);
        }

        $antes = $this->resumen($contrato);
        $contrato->fill($datos)->save();
        $despues = $this->resumen($contrato->refresh());

        if ($antes !== $despues) {
            $texto = "Cambió tu asignación en {$contrato->zona?->name}: {$despues}.";
            $this->avisar($contrato, $texto, "Cambió la asignación de {$contrato->vigilador?->name} en {$contrato->zona?->name}: {$despues}.");
        }

        return redirect()->route('admin.contratos')->with('status', 'Asignación actualizada.'.($activo && $antes !== $despues ? ' Avisamos al guardia y al dueño.' : ''));
    }

    public function terminar(Request $request, Contrato $contrato, ControlDeTurnos $turnos): RedirectResponse
    {
        if ($contrato->status !== 'active') {
            return redirect()->route('admin.contratos')->with('error', 'Solo se terminan asignaciones activas. Una oferta sin aceptar se borra.');
        }

        $datos = $request->validate([
            'motivo_fin' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motivo_fin.required' => 'Escribe el motivo. Queda en el historial.',
            'motivo_fin.min' => 'Escribe el motivo con un poco más de detalle.',
        ]);

        $admin = Auth::user();
        $guardia = $contrato->vigilador;

        DB::transaction(function () use ($contrato, $datos, $admin, $turnos) {
            Turno::abiertos()->where('contrato_id', $contrato->id)->with('zona', 'vigilador')->get()
                ->each(fn (Turno $t) => $turnos->cerrarPorAdmin($t, $admin, 'Asignación terminada: '.$datos['motivo_fin']));

            $contrato->forceFill([
                'status' => 'finished',
                'end_date' => now(),
                'is_working' => false,
                'motivo_fin' => $datos['motivo_fin'],
                'terminado_por_id' => $admin->id,
            ])->save();
        });

        $this->avisar(
            $contrato,
            "Tu asignación en {$contrato->zona?->name} terminó hoy. Motivo: {$datos['motivo_fin']}",
            ($guardia?->name ?? 'El guardia')." ya no cuida {$contrato->zona?->name}. El administrador asignará a otro guardia."
        );

        return redirect()->route('admin.contratos')
            ->with('status', 'Asignación terminada. Su turno abierto se cerró y avisamos al guardia y al dueño.');
    }

    public function destroy(Contrato $contrato): RedirectResponse
    {
        $tieneHistorial = Turno::where('contrato_id', $contrato->id)->exists()
            || Rondin::where('contrato_id', $contrato->id)->exists()
            || Incidente::where('contrato_id', $contrato->id)->exists();

        if (! $contrato->sePuedeBorrar() || $tieneHistorial) {
            return redirect()->route('admin.contratos')
                ->with('error', 'Esta asignación ya tiene historial de turnos o rondines, así que no se borra. Si sigue activa, termínala.');
        }

        $zona = $contrato->zona;
        $guardiaId = $contrato->status === 'offered' ? $contrato->vigilador_id : null;
        $eraSolicitud = $contrato->status === 'pending';

        DB::transaction(function () use ($contrato) {
            Notification::where('contrato_id', $contrato->id)->delete();
            $contrato->delete();
        });

        if ($guardiaId) {
            Notification::create([
                'user_id' => $guardiaId,
                'message' => "La oferta para cuidar {$zona?->name} se canceló.",
                'read' => false,
            ]);
        }
        if ($eraSolicitud && $zona?->user_id && $zona->user_id !== Auth::id()) {
            Notification::create([
                'user_id' => $zona->user_id,
                'message' => "El administrador cerró tu solicitud de guardia para {$zona->name}. Si la necesitas, puedes pedirla de nuevo.",
                'read' => false,
            ]);
        }

        return redirect()->route('admin.contratos')->with('status', 'Listo, se borró.');
    }

    /** Guardias que pueden recibir una asignación ahora. */
    private function guardiasDisponibles()
    {
        return User::where('role', 'vigilador')
            ->where('is_suspended', false)
            ->where(fn ($q) => $q->where('is_inactive', false)->orWhereNull('is_inactive'))
            ->whereHas('documents', fn ($q) => $q->where('verified', true))
            ->whereDoesntHave('contratos', fn ($q) => $q->where('status', 'active'))
            ->orderBy('name')
            ->get();
    }

    private function resumen(Contrato $contrato): string
    {
        return "turno {$contrato->type}, del {$contrato->start_date?->format('d/m/Y')} al {$contrato->end_date?->format('d/m/Y')}";
    }

    /** Avisa al guardia y, si la asignación estaba activa, al dueño del predio. */
    private function avisar(Contrato $contrato, string $alGuardia, string $alDueno): void
    {
        if ($contrato->vigilador_id) {
            Notification::create(['user_id' => $contrato->vigilador_id, 'contrato_id' => $contrato->id, 'message' => $alGuardia, 'read' => false]);
        }

        $dueno = $contrato->zona?->user_id;
        if ($dueno && $dueno !== Auth::id() && in_array($contrato->status, ['active', 'finished'], true)) {
            Notification::create(['user_id' => $dueno, 'contrato_id' => $contrato->id, 'message' => $alDueno, 'read' => false]);
        }
    }

    private function mensajes(): array
    {
        return [
            'zona_id.required' => 'Elige el predio.',
            'vigilador_id.required' => 'Elige al guardia.',
            'start_date.after_or_equal' => 'La fecha de inicio no puede ser antes de hoy.',
            'end_date.after' => 'La fecha de fin debe ser después del inicio.',
            'end_date.after_or_equal' => 'La fecha de fin no puede ser antes de hoy.',
        ];
    }
}
