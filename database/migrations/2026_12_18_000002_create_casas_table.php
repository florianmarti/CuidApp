<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Casas de una zona. Se cobra por casa, no por persona: en una casa pueden
 * vivir varios vecinos con cuenta, pero el adeudo es uno.
 *
 * Las columnas stripe_id, pm_type, pm_last_four y trial_ends_at son las que
 * Laravel Cashier necesita en el modelo que paga (el "Billable"). Aquí el que
 * paga es la casa, así que van en esta tabla y no en users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->string('calle');
            $table->string('numero', 20);
            // Cadena vacía en vez de NULL: en MySQL dos NULL no chocan en un
            // índice único y podríamos registrar la misma casa dos veces.
            $table->string('interior', 20)->default('');
            $table->string('referencia')->nullable();
            $table->boolean('activa')->default(true);

            // Columnas de Laravel Cashier
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            $table->timestamps();

            $table->unique(['zona_id', 'calle', 'numero', 'interior']);
        });

        Schema::create('casa_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casa_id')->constrained('casas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // El titular es quien recibe los recordatorios primero y figura en Stripe.
            $table->boolean('es_titular')->default(false);
            $table->timestamps();

            $table->unique(['casa_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casa_user');
        Schema::dropIfExists('casas');
    }
};
