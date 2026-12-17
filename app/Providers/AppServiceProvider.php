<?php

namespace App\Providers;

use App\Contracts\PasarelaPagos;
use App\Models\Casa;
use App\Services\Cobros\StripePasarela;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Cashier trae su propia ruta /stripe/webhook que acepta avisos sin
        // firma cuando falta el secreto. Usamos la nuestra (ver routes/web.php).
        Cashier::ignoreRoutes();

        // Cuando la app pide "una pasarela de pago", le damos Stripe.
        // En los tests se cambia por una falsa con $this->instance(...).
        $this->app->bind(PasarelaPagos::class, StripePasarela::class);
    }

    public function boot(): void
    {
        // Quien paga en CuidApp es la casa, no el usuario.
        Cashier::useCustomerModel(Casa::class);
    }
}
