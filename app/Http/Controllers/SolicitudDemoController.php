<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\SolicitudDemo;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SolicitudDemoController extends Controller
{
    /**
     * Guarda la solicitud de demo de la portada y avisa a los administradores.
     */
    public function store(Request $request): RedirectResponse
    {
        // Trampa para bots: el campo "sitio_web" está oculto para personas.
        // Si viene lleno, respondemos como si todo saliera bien y no guardamos nada.
        if (filled($request->input('sitio_web'))) {
            return redirect()->to(route('home').'#demo')->with('demo_enviada', true);
        }

        $request->merge([
            'telefono' => PhoneNumber::normalize($request->telefono) ?? $request->telefono,
        ]);

        $datos = $request->validateWithBag('demo', [
            'nombre' => ['required', 'string', 'max:120'],
            'empresa' => ['nullable', 'string', 'max:160'],
            'perfil' => ['required', Rule::in(array_keys(SolicitudDemo::PERFILES))],
            'telefono' => ['required', 'regex:/^\+52\d{10}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'guardias' => ['nullable', Rule::in(SolicitudDemo::GUARDIAS)],
            'mensaje' => ['nullable', 'string', 'max:1000'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'perfil.required' => 'Elige quién eres.',
            'telefono.required' => 'Escribe un teléfono para contactarte.',
            'telefono.regex' => 'Escribe un teléfono de México de 10 dígitos.',
            'email.email' => 'Revisa el correo.',
        ]);

        $solicitud = SolicitudDemo::create($datos);

        Notification::notifyAdmins(
            "Nueva solicitud de demo: {$solicitud->nombre}"
            .($solicitud->empresa ? " ({$solicitud->empresa})" : '')
            .', '.PhoneNumber::display($solicitud->telefono).'.',
            ['data' => ['solicitud_demo_id' => $solicitud->id]]
        );

        return redirect()->to(route('home').'#demo')->with('demo_enviada', true);
    }

    /** Lista para el admin, la más nueva arriba. */
    public function index(): View
    {
        return view('admin.solicitudes', [
            'solicitudes' => SolicitudDemo::latest()->paginate(30),
        ]);
    }

    public function atender(SolicitudDemo $solicitud): RedirectResponse
    {
        $solicitud->forceFill(['atendida' => ! $solicitud->atendida])->save();

        return back()->with('status', $solicitud->atendida ? 'Marcada como atendida.' : 'Marcada como pendiente.');
    }
}
