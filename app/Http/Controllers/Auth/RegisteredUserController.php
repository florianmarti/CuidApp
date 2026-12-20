<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use App\Notifications\ConfirmEmail;
use Illuminate\Support\Str;
use App\Models\Notification;
use App\Rules\CorreoConDominioReal;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Log;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // Normalizamos el teléfono a +52XXXXXXXXXX antes de validar, para que la
        // regla "unique" compare números en el mismo formato.
        $request->merge([
            'phone_number' => PhoneNumber::normalize($request->phone_number) ?? $request->phone_number,
        ]);

        // La validación va FUERA del try: si falla, Laravel regresa al formulario
        // con los errores de cada campo, que es lo que queremos.
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users', new CorreoConDominioReal],
            'address' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'regex:/^\+52\d{10}$/', 'unique:users,phone_number'],
            'role' => ['required', 'in:user,vigilador'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'phone_number.regex' => 'Escribe un teléfono de México de 10 dígitos.',
            'phone_number.unique' => 'Ese teléfono ya está registrado.',
            'role.required' => 'Elige si eres cliente o guardia.',
            'role.in' => 'Elige si eres cliente o guardia.',
            'email.unique' => 'Ese correo ya tiene cuenta. Entra o usa "¿Olvidaste tu contraseña?".',
        ]);

        try {
            $token = Str::random(60);

            $user = new User([
                'name' => $request->name,
                'email' => $request->email,
                'address' => $request->address,
                'phone_number' => $request->phone_number,
                'password' => Hash::make($request->password),
            ]);
            // Campos de permisos: se asignan a propósito, fuera de $fillable.
            $user->forceFill([
                'role' => $request->role,
                'phone_verified' => false,
                'is_confirmed' => false,
                // En la base guardamos solo el hash; el token en claro va en el correo.
                'confirmation_token' => User::hashConfirmationToken($token),
            ])->save();

            Notification::notifyAdmins(
                "El usuario {$user->name} se registró con el teléfono ".PhoneNumber::display($user->phone_number).'. Verifícalo.'
            );

            // Si el correo no sale (servidor de correo caído), la cuenta ya
            // existe: puede pedir otro enlace con "Reenviar".
            try {
                $user->notify(new ConfirmEmail($token));
            } catch (\Throwable $e) {
                Log::error('No se pudo enviar el correo de confirmación', ['exception' => get_class($e), 'message' => $e->getMessage()]);
            }

            return redirect('/login')->with('status', "Listo. Te mandamos un enlace a {$user->email} para confirmar tu cuenta. Si no lo ves, revisa la carpeta de spam o pide otro.");
        } catch (\Throwable $e) {
            // Guardamos el detalle técnico en el log (sin datos del usuario) y al
            // usuario le mostramos un mensaje general: los mensajes de excepción
            // pueden revelar tablas, rutas o datos internos.
            Log::error('Error al registrar usuario', ['exception' => get_class($e), 'message' => $e->getMessage()]);

            return redirect()->back()
                ->withErrors(['error' => 'No pudimos crear tu cuenta en este momento. Intenta de nuevo en unos minutos.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }
    }
}
