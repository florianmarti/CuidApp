<?php

namespace App\Support;

/**
 * Textos de estado de cuenta que se repiten en el login y en el middleware.
 * Tenerlos en un solo lugar evita que un texto se actualice y el otro no.
 */
class AccountMessages
{
    public static function suspended(): string
    {
        $email = config('cuidapp.contact_email');

        return $email
            ? "Tu cuenta está suspendida. Escríbenos a {$email} para resolverlo."
            : 'Tu cuenta está suspendida. Contacta al administrador para resolverlo.';
    }

    public static function inactive(): string
    {
        return 'Tu cuenta fue dada de baja. Contacta al administrador para más información.';
    }
}
