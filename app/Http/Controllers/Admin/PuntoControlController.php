<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PuntoControl;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\Request;

/**
 * El admin dibuja los puntos de control de cada predio sobre un mapa
 * (Leaflet + OpenStreetMap, sin llave de API ni costo).
 *
 * Un punto no se borra: se desactiva. Así sus rondines viejos siguen
 * apareciendo en los reportes con su nombre.
 */
class PuntoControlController extends Controller
{
    public function zonas()
    {
        $zonas = Zona::withCount(['puntosControl as puntos_activos' => fn ($q) => $q->where('activo', true)])
            ->with(['user', 'contratos' => fn ($q) => $q->vigente()->with('vigilador')])
            ->orderBy('name')
            ->get();

        // Posibles dueños: cuentas de vecino/cliente. Si no hay dueño con cuenta, el predio queda a nombre del admin.
        $duenos = User::where('role', 'user')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.puntos.zonas', compact('zonas', 'duenos'));
    }

    /**
     * El admin da de alta un predio (por ejemplo, un cliente de la empresa de seguridad)
     * y pasa directo al mapa para poner el primer punto.
     */
    public function storePredio(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'user_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where('role', 'user')],
        ], [], ['name' => 'nombre del predio', 'user_id' => 'dueño']);

        $zona = Zona::create([
            'name' => $datos['name'],
            'user_id' => $datos['user_id'] ?? $request->user()->id,
        ]);

        return redirect()->route('admin.puntos.index', $zona)
            ->with('status', "Predio «{$zona->name}» creado. Ahora toca el mapa donde está el primer punto.");
    }

    public function index(Zona $zona)
    {
        $puntos = $zona->puntosControl()->get();

        return view('admin.puntos.index', [
            'zona' => $zona,
            'puntos' => $puntos,
            'puntosJson' => $puntos->map(fn (PuntoControl $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'lat' => $p->latitud,
                'lng' => $p->longitud,
                'radio' => $p->radio_metros,
                'activo' => $p->activo,
            ])->values(),
        ]);
    }

    public function store(Request $request, Zona $zona)
    {
        $zona->puntosControl()->create($this->validar($request) + ['activo' => true]);

        return redirect()->route('admin.puntos.index', $zona)->with('status', 'Punto de control creado.');
    }

    public function update(Request $request, PuntoControl $punto)
    {
        $punto->update($this->validar($request));

        return redirect()->route('admin.puntos.index', $punto->zona_id)->with('status', 'Punto de control actualizado.');
    }

    public function toggle(PuntoControl $punto)
    {
        $punto->update(['activo' => ! $punto->activo]);

        return redirect()->route('admin.puntos.index', $punto->zona_id)
            ->with('status', $punto->activo ? 'Punto reactivado.' : 'Punto desactivado. Sus rondines anteriores siguen en los reportes.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            // Menos de 10 m no sirve: el GPS de un celular en la ciudad se
            // equivoca entre 5 y 30 m y el guardia nunca podría registrar.
            'radio_metros' => ['required', 'integer', 'between:10,200'],
            'frecuencia_minutos' => ['required', 'integer', 'between:10,720'],
        ], [
            'latitud.required' => 'Haz clic en el mapa para ubicar el punto.',
            'radio_metros.between' => 'El radio debe estar entre 10 y 200 metros.',
            'frecuencia_minutos.between' => 'La frecuencia debe estar entre 10 y 720 minutos.',
        ]);
    }
}
