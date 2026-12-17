<?php

namespace App\Support;

/**
 * Teléfonos de México en formato E.164: +52 seguido de 10 dígitos.
 *
 * Guardar siempre el mismo formato importa porque WhatsApp, los SMS y la
 * validación de "unique" necesitan comparar números iguales. Antes se guardaba
 * "(55) 1234 5678" para unos y "5512345678" para otros.
 */
class PhoneNumber
{
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);

        return match (true) {
            strlen($digits) === 10 => '+52'.$digits,
            strlen($digits) === 12 && str_starts_with($digits, '52') => '+'.$digits,
            // Formato viejo de celulares: 52 1 + 10 dígitos.
            strlen($digits) === 13 && str_starts_with($digits, '521') => '+52'.substr($digits, 3),
            default => null,
        };
    }

    /** Para mostrar: +52 55 1234 5678 */
    public static function display(?string $e164): string
    {
        if (! $e164 || ! preg_match('/^\+52(\d{2})(\d{4})(\d{4})$/', $e164, $m)) {
            return (string) $e164;
        }

        return "+52 {$m[1]} {$m[2]} {$m[3]}";
    }

    /** Enlace de WhatsApp (wa.me pide solo dígitos, sin el +). */
    public static function whatsappUrl(?string $e164): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $e164);

        return $digits ? 'https://wa.me/'.$digits : null;
    }
}
