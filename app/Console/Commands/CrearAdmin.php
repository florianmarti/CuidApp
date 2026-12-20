<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Exception\RuntimeException;

/**
 * Crea la cuenta de administrador, la cambia a admin o le cambia la contraseña.
 *
 * Uso en el servidor:  php artisan cuidapp:crear-admin tu@correo.com --nombre="Tu nombre"
 *
 * La contraseña nunca se muestra. Si la terminal no puede ocultar lo que se
 * escribe (pasa en hosting compartido, donde PHP no puede usar `stty`), el
 * comando no la pide y explica cómo pasarla oculta con `read -s` de bash y
 * la opción --clave-stdin.
 */
class CrearAdmin extends Command
{
    protected $signature = 'cuidapp:crear-admin
        {email : Correo con el que vas a entrar}
        {--nombre= : Nombre visible (solo para una cuenta nueva)}
        {--clave-stdin : Leer la contraseña de la entrada estándar (una línea), sin preguntar}
        {--si : Con --clave-stdin, confirma que puede cambiar una cuenta que ya existe}';

    protected $description = 'Crea un administrador, da permisos de admin o cambia la contraseña de un admin';

    /** De dónde lee --clave-stdin. Los tests lo cambian por un archivo. */
    public static string $entrada = 'php://stdin';

    private const MINIMO = 12;

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Ese correo no es válido.');

            return self::FAILURE;
        }

        $usuario = User::where('email', $email)->first();

        if ($usuario && ! $this->autorizaCambio($usuario)) {
            return $this->option('clave-stdin') ? self::FAILURE : self::SUCCESS;
        }

        $clave = $this->option('clave-stdin') ? $this->leerDeEntrada() : $this->preguntarOculta();
        if ($clave === null) {
            return self::FAILURE;
        }

        if (mb_strlen($clave) < self::MINIMO) {
            $this->error('La contraseña debe tener al menos '.self::MINIMO.' caracteres. No se cambió nada.');

            return self::FAILURE;
        }

        $nuevo = ! $usuario;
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

        $this->info(($nuevo ? 'Listo: se creó el administrador ' : 'Listo: se actualizó ').$email.'. Entra en '.config('app.url').'/login');

        return self::SUCCESS;
    }

    private function autorizaCambio(User $usuario): bool
    {
        if ($this->option('clave-stdin')) {
            if (! $this->option('si')) {
                $this->error("Ya existe una cuenta con {$usuario->email}. Agrega --si para cambiarla. No se cambió nada.");

                return false;
            }

            return true;
        }

        $pregunta = $usuario->role === 'admin'
            ? "{$usuario->email} ya es administrador. ¿Le cambio la contraseña?"
            : "Ya existe una cuenta con {$usuario->email} (rol: {$usuario->role}). ¿La convierto en administrador y le cambio la contraseña?";

        if (! $this->confirm($pregunta)) {
            $this->info('No se cambió nada.');

            return false;
        }

        return true;
    }

    /** Pide la contraseña dos veces sin mostrarla. Si no se puede ocultar, no la pide. */
    private function preguntarOculta(): ?string
    {
        try {
            // false: nunca caer a una pregunta visible si la terminal no puede ocultar.
            $clave = (string) $this->secret('Contraseña (mínimo '.self::MINIMO.' caracteres, no se ve al escribir)', false);
            $repetida = (string) $this->secret('Escríbela otra vez', false);
        } catch (RuntimeException) {
            $email = $this->argument('email');
            $this->error('Esta terminal no puede ocultar lo que escribes, así que no te pido la contraseña aquí. No se cambió nada.');
            $this->line('Pégalo así (bash oculta lo que escribes con read -s):');
            $this->line('');
            $this->line('read -rsp "Contraseña: " C1; echo; read -rsp "Otra vez: " C2; echo; [ "$C1" = "$C2" ] && printf \'%s\n\' "$C1" | php artisan cuidapp:crear-admin '.$email.' --clave-stdin --si || echo "No coinciden"; unset C1 C2');

            return null;
        }

        if ($clave !== $repetida) {
            $this->error('Las contraseñas no coinciden. No se cambió nada.');

            return null;
        }

        return $clave;
    }

    private function leerDeEntrada(): ?string
    {
        $flujo = @fopen(self::$entrada, 'r');
        $linea = $flujo ? fgets($flujo) : false;
        if ($flujo) {
            fclose($flujo);
        }

        if ($linea === false) {
            $this->error('No llegó ninguna contraseña por la entrada estándar. No se cambió nada.');

            return null;
        }

        return rtrim($linea, "\r\n");
    }
}
