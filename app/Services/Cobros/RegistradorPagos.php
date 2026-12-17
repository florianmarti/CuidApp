<?php

namespace App\Services\Cobros;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar donde se registran pagos.
 *
 * Todo pasa dentro de una transacción y con el cargo bloqueado
 * (lockForUpdate): si llegan dos avisos de Stripe al mismo tiempo, el segundo
 * espera al primero y ve que el pago ya existe.
 */
class RegistradorPagos
{
    /**
     * Pago confirmado por Stripe. Devuelve null si esa sesión ya estaba registrada.
     */
    public function registrarDesdeStripe(
        Cargo $cargo,
        int $montoCentavos,
        string $checkoutSessionId,
        ?string $paymentIntentId,
    ): ?Pago {
        return DB::transaction(function () use ($cargo, $montoCentavos, $checkoutSessionId, $paymentIntentId) {
            $cargo = Cargo::whereKey($cargo->id)->lockForUpdate()->firstOrFail();

            if (Pago::where('stripe_checkout_session_id', $checkoutSessionId)->exists()) {
                return null;
            }

            $pago = new Pago([
                'monto_centavos' => $montoCentavos,
                'metodo' => 'stripe',
                'referencia' => $paymentIntentId,
                'stripe_checkout_session_id' => $checkoutSessionId,
                'stripe_payment_intent_id' => $paymentIntentId,
                'pagado_el' => now(),
            ]);

            return $this->guardar($cargo, $pago);
        });
    }

    /**
     * Pago en efectivo o transferencia que registra el comité.
     */
    public function registrarManual(
        Cargo $cargo,
        User $registradoPor,
        int $montoCentavos,
        string $metodo,
        Carbon $pagadoEl,
        ?string $referencia = null,
        ?string $notas = null,
        ?UploadedFile $comprobante = null,
    ): Pago {
        return DB::transaction(function () use ($cargo, $registradoPor, $montoCentavos, $metodo, $pagadoEl, $referencia, $notas, $comprobante) {
            $cargo = Cargo::whereKey($cargo->id)->lockForUpdate()->firstOrFail();

            $pago = new Pago([
                'monto_centavos' => $montoCentavos,
                'metodo' => $metodo,
                'referencia' => $referencia,
                'notas' => $notas,
                'pagado_el' => $pagadoEl,
            ]);
            $pago->registrado_por = $registradoPor->id;

            if ($comprobante) {
                $pago->comprobante_path = $comprobante->store('comprobantes', Pago::DISCO_COMPROBANTES);
            }

            return $this->guardar($cargo, $pago);
        });
    }

    private function guardar(Cargo $cargo, Pago $pago): Pago
    {
        $pago->cargo_id = $cargo->id;
        $pago->casa_id = $cargo->casa_id;
        $pago->save();

        // El cargo se marca pagado solo cuando lo abonado cubre el total.
        // Un pago parcial queda registrado y el cargo sigue pendiente.
        if ($cargo->estado === Cargo::PENDIENTE && $cargo->restanteCentavos() === 0) {
            $cargo->forceFill(['estado' => Cargo::PAGADO, 'pagado_el' => $pago->pagado_el])->save();
        }

        return $pago;
    }
}
