<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\EventoWebhook;
use App\Models\Notification;
use App\Services\Cobros\RegistradorPagos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recibe los avisos de Stripe.
 *
 * Reglas que sigue:
 * 1. Un pago se marca SOLO aquí, nunca cuando el vecino vuelve de la página
 *    de Stripe. Volver a "gracias" no prueba que el dinero llegó; el aviso
 *    firmado de Stripe sí.
 * 2. Cada evento se procesa una vez (tabla eventos_webhook).
 * 3. Si algo falla respondemos 500 y Stripe lo reintenta más tarde; como todo
 *    va en una transacción, el reintento empieza limpio.
 */
class StripeWebhookController extends Controller
{
    public function __construct(private RegistradorPagos $registrador)
    {
    }

    public function __invoke(Request $request): Response
    {
        $evento = json_decode($request->getContent(), true);

        if (! is_array($evento) || empty($evento['id']) || empty($evento['type'])) {
            return response('Evento inválido', 400);
        }

        DB::transaction(function () use ($evento) {
            $yaProcesado = EventoWebhook::where('stripe_event_id', $evento['id'])->lockForUpdate()->exists();

            if ($yaProcesado) {
                return;
            }

            match ($evento['type']) {
                'checkout.session.completed',
                'checkout.session.async_payment_succeeded' => $this->sesionPagada($evento['data']['object'] ?? []),
                'checkout.session.async_payment_failed' => $this->sesionFallida($evento['data']['object'] ?? []),
                default => null,
            };

            EventoWebhook::create([
                'stripe_event_id' => $evento['id'],
                'tipo' => $evento['type'],
                'procesado_el' => now(),
            ]);
        });

        return response('OK', 200);
    }

    private function sesionPagada(array $sesion): void
    {
        // Con SPEI, "completed" llega cuando el vecino ve su CLABE, todavía sin
        // dinero (payment_status = unpaid). El pago real llega después con
        // async_payment_succeeded, que ya trae payment_status = paid.
        if (($sesion['payment_status'] ?? null) !== 'paid') {
            return;
        }

        $cargo = $this->cargoDeLaSesion($sesion);

        if (! $cargo) {
            return;
        }

        if (strtolower($sesion['currency'] ?? '') !== 'mxn') {
            Log::warning('Pago de Stripe en otra moneda ignorado.', ['session' => $sesion['id'] ?? null]);

            return;
        }

        $this->registrador->registrarDesdeStripe(
            $cargo,
            (int) ($sesion['amount_total'] ?? 0),
            (string) $sesion['id'],
            $sesion['payment_intent'] ?? null,
        );
    }

    private function sesionFallida(array $sesion): void
    {
        $cargo = $this->cargoDeLaSesion($sesion);

        if (! $cargo) {
            return;
        }

        foreach ($cargo->casa->vecinos as $vecino) {
            Notification::create([
                'user_id' => $vecino->id,
                'message' => "No se pudo confirmar tu pago de {$cargo->concepto}. Tu adeudo sigue pendiente; puedes intentarlo de nuevo desde Mi cuenta.",
                'read' => false,
                'data' => ['cargo_id' => $cargo->id],
            ]);
        }
    }

    private function cargoDeLaSesion(array $sesion): ?Cargo
    {
        $cargoId = $sesion['metadata']['cargo_id'] ?? null;
        $cargo = $cargoId ? Cargo::with('casa')->find($cargoId) : null;

        if (! $cargo) {
            // No es un pago de cargo nuestro (o el cargo se borró). Lo dejamos
            // en el log sin datos personales y respondemos 200 para que
            // Stripe no lo reintente para siempre.
            Log::warning('Sesión de Stripe sin cargo conocido.', ['session' => $sesion['id'] ?? null]);

            return null;
        }

        // Defensa extra: la casa del metadata debe coincidir con la del cargo.
        if ((string) ($sesion['metadata']['casa_id'] ?? '') !== (string) $cargo->casa_id) {
            Log::warning('Sesión de Stripe con casa que no coincide.', ['session' => $sesion['id'] ?? null]);

            return null;
        }

        return $cargo;
    }
}
