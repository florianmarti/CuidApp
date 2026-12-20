<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\SolicitudDemo;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Clientes: quien contrata el servicio. Por ahora no entran a CuidApp con
 * su propia cuenta (salvo que ya la tengan como dueños de un predio); el admin
 * les comparte el enlace del reporte.
 */
class ClientesController extends Controller
{
    public function index(): View
    {
        return view('admin.clientes.index', [
            'clientes' => Cliente::with(['contratosServicio.zonas'])->orderBy('nombre')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $solicitud = $request->filled('solicitud') ? SolicitudDemo::find($request->integer('solicitud')) : null;

        if ($solicitud?->cliente) {
            // Ya se convirtió: mejor ir a su ficha que duplicarlo.
            abort(redirect()->route('admin.clientes.show', $solicitud->cliente));
        }

        return view('admin.clientes.form', [
            'cliente' => new Cliente($solicitud ? [
                'nombre' => $solicitud->nombre,
                'empresa' => $solicitud->empresa,
                'telefono' => $solicitud->telefono,
                'correo' => $solicitud->email,
                'notas' => $solicitud->mensaje,
            ] : []),
            'solicitud' => $solicitud,
            'cuentas' => $this->cuentasDeDuenos(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        if (! empty($datos['solicitud_demo_id']) && Cliente::where('solicitud_demo_id', $datos['solicitud_demo_id'])->exists()) {
            return redirect()->route('admin.clientes.index')->with('error', 'Esa solicitud de demo ya es cliente.');
        }

        $cliente = Cliente::create($datos);

        if ($cliente->solicitud_demo_id) {
            SolicitudDemo::whereKey($cliente->solicitud_demo_id)->update(['atendida' => true]);
        }

        return redirect()->route('admin.clientes.show', $cliente)
            ->with('status', 'Cliente guardado. Ahora agrégale su contrato de servicio.');
    }

    public function show(Cliente $cliente): View
    {
        $cliente->load('contratosServicio.zonas.user', 'contratosServicio.terminadoPor', 'user', 'solicitudDemo');

        $zonas = $cliente->contratosServicio->flatMap->zonas->pluck('id')->unique();
        $asignaciones = Contrato::with('vigilador')
            ->whereIn('zona_id', $zonas)
            ->whereIn('status', ['active', 'offered', 'pending'])
            ->get()
            ->groupBy('zona_id');

        return view('admin.clientes.show', compact('cliente', 'asignaciones'));
    }

    public function edit(Cliente $cliente): View
    {
        return view('admin.clientes.form', [
            'cliente' => $cliente,
            'solicitud' => null,
            'cuentas' => $this->cuentasDeDuenos(),
        ]);
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $datos = $this->validar($request);
        unset($datos['solicitud_demo_id']);
        $cliente->update($datos);

        return redirect()->route('admin.clientes.show', $cliente)->with('status', 'Datos del cliente guardados.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        if ($cliente->contratosServicio()->exists()) {
            return redirect()->route('admin.clientes.show', $cliente)
                ->with('error', 'Este cliente tiene contratos de servicio, así que no se borra. Si ya no trabaja con ustedes, termina su contrato.');
        }

        $cliente->delete();

        return redirect()->route('admin.clientes.index')->with('status', 'Cliente borrado.');
    }

    private function validar(Request $request): array
    {
        if ($request->filled('telefono')) {
            $request->merge(['telefono' => PhoneNumber::normalize($request->telefono) ?? $request->telefono]);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'empresa' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'regex:/^\+52\d{10}$/'],
            'correo' => ['nullable', 'email', 'max:255'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'user')],
            'solicitud_demo_id' => ['nullable', 'integer', 'exists:solicitudes_demo,id'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ], [
            'nombre.required' => 'Escribe el nombre del cliente.',
            'telefono.regex' => 'Escribe un teléfono de México de 10 dígitos.',
            'correo.email' => 'Revisa el correo.',
        ]);
    }

    /** Cuentas de dueños de predio, por si el cliente ya tiene una. */
    private function cuentasDeDuenos()
    {
        return User::where('role', 'user')->orderBy('name')->get(['id', 'name', 'email']);
    }
}
