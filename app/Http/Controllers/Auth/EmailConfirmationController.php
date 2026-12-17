<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class EmailConfirmationController extends Controller
{
    public function confirm(string $token): RedirectResponse
    {
        // Ya no escribimos el token en el log: quien leyera el log podía
        // confirmar cuentas ajenas.
        //
        // Buscamos por el hash del token. El segundo where es para cuentas
        // registradas antes de la Fase 0, que tienen el token guardado en claro.
        $user = User::where('confirmation_token', User::hashConfirmationToken($token))
            ->orWhere('confirmation_token', $token)
            ->first();

        if (! $user) {
            return redirect('/login')->with('error', 'El enlace de confirmación no es válido o ya se usó.');
        }

        $user->forceFill([
            'is_confirmed' => true,
            'confirmation_token' => null,
        ])->save();

        return redirect('/login')->with('status', 'Correo confirmado. Ahora puedes iniciar sesión.');
    }
}
