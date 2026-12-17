<?php

namespace Tests\Fakes;

use App\Contracts\PasarelaPagos;
use App\Models\Cargo;

/**
 * Pasarela de mentira para los tests: no llama a Stripe, solo anota qué
 * cargo se quiso pagar y devuelve una URL inventada.
 */
class PasarelaFalsa implements PasarelaPagos
{
    public array $cargosCobrados = [];

    public function urlDePago(Cargo $cargo): string
    {
        $this->cargosCobrados[] = $cargo->id;

        return 'https://pagos.prueba.test/sesion/'.$cargo->id;
    }
}
