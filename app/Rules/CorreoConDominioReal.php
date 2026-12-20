<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Revisa que el dominio del correo pueda recibir correo (tiene registro MX,
 * o al menos A). Atrapa errores como "gmial.com" al momento del registro,
 * gratis y sin servicios externos. No prueba que el buzón exista: eso lo
 * confirma el enlace que le llega por correo.
 */
class CorreoConDominioReal implements ValidationRule
{
    /** Los tests cambian la consulta DNS por una función propia. */
    public static ?Closure $resolver = null;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! config('cuidapp.verificar_dominio_correo')) {
            return;
        }

        $dominio = mb_strtolower((string) substr((string) strrchr((string) $value, '@'), 1));
        if ($dominio === '') {
            return; // La regla "email" ya avisa que el formato está mal.
        }

        $resolver = self::$resolver ?? fn (string $d) => checkdnsrr($d.'.', 'MX') || checkdnsrr($d.'.', 'A');

        if (! $resolver($dominio)) {
            $fail("No encontramos el dominio @{$dominio}. Revisa que esté bien escrito (por ejemplo, gmail.com o hotmail.com).");
        }
    }
}
