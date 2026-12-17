<?php

namespace App\Contracts;

use App\Models\Cargo;

/**
 * Lo que la app necesita de una pasarela de pago: una página donde el vecino
 * pague un cargo. Hoy la implementa Stripe; en los tests usamos una falsa.
 *
 * Programar contra esta interfaz (y no directo contra Stripe) es lo que
 * permite que los tests nunca llamen a Stripe de verdad.
 */
interface PasarelaPagos
{
    /**
     * Devuelve la URL a la que mandamos al vecino para pagar.
     *
     * @throws \App\Exceptions\PagosEnLineaNoConfigurados
     */
    public function urlDePago(Cargo $cargo): string;
}
