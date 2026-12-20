<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de demo que llegan desde la portada pública.
 *
 * Todavía no hay cobro en línea, así que la portada no "vende": junta los
 * datos de la empresa de seguridad o del dueño del predio para que Mostrodev
 * le muestre CuidApp. El admin las ve en /admin/solicitudes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_demo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('empresa')->nullable();
            // empresa_seguridad | dueno_predio | otro
            $table->string('perfil', 30);
            $table->string('telefono', 20);
            $table->string('email')->nullable();
            $table->string('guardias', 20)->nullable();
            $table->text('mensaje')->nullable();
            $table->boolean('atendida')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_demo');
    }
};
