<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Puntos de control de un predio (zona). Cada punto es un círculo: centro
 * (latitud, longitud) y radio. El guardia tiene que estar dentro para
 * registrar su rondín.
 *
 * decimal(10,7) y no float: float redondea y puede mover un punto varios
 * metros. Con 7 decimales la precisión es de ~1 cm.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zonas', function (Blueprint $table) {
            // Marca los predios de demostración: su reporte lo dice en grande.
            $table->boolean('es_demo')->default(false);
        });

        Schema::create('puntos_control', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->string('nombre');
            $table->decimal('latitud', 10, 7);
            $table->decimal('longitud', 10, 7);
            $table->unsignedSmallInteger('radio_metros')->default(25);
            // Cada cuánto debe pasar el guardia por aquí.
            $table->unsignedSmallInteger('frecuencia_minutos')->default(60);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puntos_control');
        Schema::table('zonas', function (Blueprint $table) {
            $table->dropColumn('es_demo');
        });
    }
};
