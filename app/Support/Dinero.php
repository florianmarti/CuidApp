<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Dinero en centavos.
 *
 * Toda la app guarda montos como enteros en centavos (35000 = $350.00).
 * Esta clase convierte entre lo que escribe una persona ("350", "350.5",
 * "$1,200.00") y centavos, sin pasar nunca por float. Un float como 0.1 + 0.2
 * da 0.30000000000000004; con enteros eso no pasa.
 */
class Dinero
{
    /**
     * "1,200.50" => 120050. Devuelve null si el texto no es un monto válido.
     */
    public static function aCentavos(string|int|null $texto): ?int
    {
        if ($texto === null) {
            return null;
        }

        $limpio = str_replace(['$', ',', ' ', 'MXN', 'mxn'], '', trim((string) $texto));

        if (! preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $limpio, $partes)) {
            return null;
        }

        $pesos = (int) $partes[1];
        $centavos = isset($partes[2]) ? (int) str_pad($partes[2], 2, '0') : 0;

        return $pesos * 100 + $centavos;
    }

    /**
     * 120050 => "$1,200.50"
     */
    public static function formato(int $centavos): string
    {
        if ($centavos < 0) {
            throw new InvalidArgumentException('El monto no puede ser negativo.');
        }

        return '$'.number_format(intdiv($centavos, 100)).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
