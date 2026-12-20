<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ConfirmEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Reenviar el correo de confirmación" para quien no lo recibió.
 * La respuesta es la misma exista o no la cuenta, para no revelar qué
 * correos están registrados.
 */
class ReenviarConfirmacionController extends Controller
{
    public function create(): View
    {
        return view('auth.reenviar-confirmacion');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']], [
            'email.required' => 'Escribe el correo con el que te registraste.',
        ]);

        $user = User::where('email', mb_strtolower(trim($request->input('email'))))->first();

        if ($user && ! $user->is_confirmed) {
            $token = Str::random(60);
            $user->forceFill(['confirmation_token' => User::hashConfirmationToken($token)])->save();

            try {
                $user->notify(new ConfirmEmail($token));
            } catch (\Throwable $e) {
                Log::error('No se pudo reenviar el correo de confirmación', ['exception' => get_class($e), 'message' => $e->getMessage()]);
            }
        }

        return redirect()->route('login')->with('status', 'Si ese correo está registrado y falta confirmarlo, te mandamos un enlace nuevo. Revisa también la carpeta de spam.');
    }
}
