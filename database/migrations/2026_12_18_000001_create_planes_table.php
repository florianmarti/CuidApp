<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan de cobro de una zona: cuánto paga cada casa al mes y cuándo vence.
 *
 * El dinero se guarda en centavos como número entero (35000 = $350.00).
 * Con decimales (float) las sumas pueden dar 349.99999; con enteros nunca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            // Una zona tiene un solo plan vigente.
            $table->foreignId('zona_id')->unique()->constrained('zonas')->cascadeOnDelete();
            $table->unsignedInteger('cuota_centavos');
            // Día del mes en que vence la cuota (1 a 28, para que exista en febrero).
            $table->unsignedTinyInteger('dia_limite_pago')->default(10);
            // Días después del vencimiento antes de considerar la casa "en mora".
            $table->unsignedTinyInteger('dias_gracia')->default(5);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planes');
    }
};
