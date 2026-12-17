<?php

namespace App\Services\Cobros;

use App\Contracts\PasarelaPagos;
use App\Exceptions\PagosEnLineaNoConfigurados;
use App\Models\Cargo;

/**
 * Cobro con Stripe Checkout a través de Laravel Cashier.
 *
 * Stripe Checkout es una página de pago hospedada por Stripe: los datos de la
 * tarjeta nunca pasan por nuestro servidor. Ofrecemos dos métodos:
 *
 * - card: tarjeta de crédito o débito, se confirma al momento.
 * - customer_balance (mx_bank_transfer): Stripe le da a la casa una CLABE
 *   propia para pagar por SPEI. El pago se confirma cuando llega la
 *   transferencia, que puede tardar; por eso Stripe avisa después con el
 *   evento checkout.session.async_payment_succeeded.
 */
class StripePasarela implements PasarelaPagos
{
    public function urlDePago(Cargo $cargo): string
    {
        if (blank(config('cashier.secret'))) {
            throw new PagosEnLineaNoConfigurados('Falta STRIPE_SECRET en el .env.');
        }

        $casa = $cargo->casa;

        $checkout = $casa->checkoutCharge(
            $cargo->restanteCentavos(),
            $cargo->concepto.' · '.$casa->direccion(),
            1,
            $this->opcionesDeSesion($cargo),
        );

        return $checkout->url;
    }

    /**
     * Opciones de la sesión de Checkout. Están separadas para poder
     * revisarlas en un test sin llamar a Stripe.
     */
    public function opcionesDeSesion(Cargo $cargo): array
    {
        $metadata = [
            'cargo_id' => (string) $cargo->id,
            'casa_id' => (string) $cargo->casa_id,
            'periodo' => $cargo->periodo,
        ];

        return [
            'payment_method_types' => ['card', 'customer_balance'],
            'payment_method_options' => [
                'customer_balance' => [
                    'funding_type' => 'bank_transfer',
                    'bank_transfer' => ['type' => 'mx_bank_transfer'],
                ],
            ],
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
            'locale' => 'es-419',
            'success_url' => route('cuenta.pago-enviado', $cargo),
            'cancel_url' => route('cuenta.index'),
        ];
    }
}
