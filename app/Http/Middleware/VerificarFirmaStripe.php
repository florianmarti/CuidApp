<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comprueba que un aviso (webhook) realmente venga de Stripe.
 *
 * Stripe firma cada aviso con el secreto STRIPE_WEBHOOK_SECRET. Si alguien
 * manda un POST falso a /stripe/webhook diciendo "esta casa ya pagó", la firma
 * no coincide y lo rechazamos.
 *
 * Diferencia con Cashier: su controlador se salta la verificación cuando el
 * secreto está vacío. Aquí no: sin secreto no aceptamos ningún aviso, porque
 * un aviso sin verificar podría marcar como pagado algo que nadie pagó.
 */
class VerificarFirmaStripe
{
    public function handle(Request $request, Closure $next): Response
    {
        $secreto = config('cashier.webhook.secret');

        if (blank($secreto)) {
            Log::warning('Webhook de Stripe rechazado: falta STRIPE_WEBHOOK_SECRET.');
            abort(403);
        }

        try {
            WebhookSignature::verifyHeader(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secreto,
                (int) config('cashier.webhook.tolerance', 300),
            );
        } catch (SignatureVerificationException) {
            abort(403);
        }

        return $next($request);
    }
}
