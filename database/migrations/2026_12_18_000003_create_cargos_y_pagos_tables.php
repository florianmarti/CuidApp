<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Libro de cobranza propio.
 *
 * - cargos: lo que una casa debe en un mes ("adeudo").
 * - pagos: cada pago recibido, venga de Stripe, efectivo o transferencia.
 *
 * Stripe cobra, pero la verdad de quién debe qué vive aquí. Así podemos
 * registrar pagos en efectivo y, si un día cambiamos de pasarela, no perdemos
 * el historial.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casa_id')->constrained('casas')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('planes')->nullOnDelete();
            // Mes que cubre el cargo, en formato AAAA-MM.
            $table->char('periodo', 7);
            $table->string('concepto');
            // Se copia la cuota al crear el cargo: si el plan sube después,
            // los meses anteriores conservan su precio original.
            $table->unsignedInteger('monto_centavos');
            $table->date('vence_el');
            $table->string('estado', 20)->default('pendiente'); // pendiente | pagado | cancelado
            $table->timestamp('pagado_el')->nullable();
            $table->timestamps();

            // Garantiza en la base de datos que no haya dos cargos del mismo
            // mes para la misma casa, aunque el comando corra dos veces.
            $table->unique(['casa_id', 'periodo']);
            $table->index(['estado', 'vence_el']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cargo_id')->constrained('cargos')->cascadeOnDelete();
            $table->foreignId('casa_id')->constrained('casas')->cascadeOnDelete();
            $table->unsignedInteger('monto_centavos');
            $table->string('metodo', 20); // stripe | efectivo | transferencia
            $table->string('referencia')->nullable();
            // Una sesión de pago de Stripe solo puede generar un pago.
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('comprobante_path')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamp('pagado_el');
            $table->timestamps();
        });

        Schema::create('eventos_webhook', function (Blueprint $table) {
            $table->id();
            // Stripe puede mandar el mismo evento más de una vez. Si su id ya
            // está aquí, lo ignoramos: así un pago nunca se registra doble.
            $table->string('stripe_event_id')->unique();
            $table->string('tipo');
            $table->timestamp('procesado_el');
            $table->timestamps();
        });

        Schema::create('recordatorios_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cargo_id')->constrained('cargos')->cascadeOnDelete();
            $table->string('tipo', 20); // previo | vencimiento | mora
            $table->timestamp('enviado_el');
            $table->timestamps();

            $table->unique(['cargo_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordatorios_pago');
        Schema::dropIfExists('eventos_webhook');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('cargos');
    }
};
