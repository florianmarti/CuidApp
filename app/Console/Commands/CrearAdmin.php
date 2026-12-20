<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Crea la cuenta de administrador (o convierte en admin una cuenta existente).
 *
 * Uso en el servidor:  php artisan cuidapp:crear-admin tu@correo.com --nombre="Tu nombre"
 *
 * La contraseña se pide en pantalla sin mostrarse, así no queda en el
 * historial de la terminal ni en el chat.
 */
class CrearAdmin extends Command
{
    protected $signature = 'cuidapp:crear-admin {email : Correo con el que vas a entrar} {--nombre= : Nombre visible (solo para una cuenta nueva)}';

    protected $description = 'Crea un administrador o da permisos de admin a una cuenta existente';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Ese correo no es válido.');

            return self::FAILURE;
        }

        $usuario = User::where('email', $email)->first();

        if ($usuario && ! $this->confirm("Ya existe una cuenta con {$email} (rol: {$usuario->role}). ¿La convierto en administrador y le cambio la contraseña?")) {
            $this->info('No se cambió nada.');

            return self::SUCCESS;
        }

        $clave = $this->secret('Contraseña (mínimo 12 caracteres, no se ve al escribir)');
        if (mb_strlen((string) $clave) < 12) {
            $this->error('La contraseña debe tener al menos 12 caracteres. No se cambió nada.');

            return self::FAILURE;
        }
        if ($this->secret('Escríbela otra vez') !== $clave) {
            $this->error('Las contraseñas no coinciden. No se cambió nada.');

            return self::FAILURE;
        }

        $usuario ??= new User(['email' => $email, 'name' => $this->option('nombre') ?: 'Administrador']);

        // role e is_confirmed no están en $fillable a propósito (Fase 0): se asignan aquí, a mano.
        $usuario->forceFill([
            'password' => Hash::make($clave),
            'role' => 'admin',
            'is_confirmed' => true,
            'email_verified_at' => $usuario->email_verified_at ?? now(),
            'is_suspended' => false,
            'is_inactive' => false,
        ])->save();

        $this->info("Listo: {$email} es administrador. Entra en ".config('app.url').'/login');

        return self::SUCCESS;
    }
}
