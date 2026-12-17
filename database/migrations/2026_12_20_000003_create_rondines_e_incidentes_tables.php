<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rondines e incidentes. Regla de oro: un rondín solo existe si un guardia
 * estuvo ahí y tomó la foto. No hay columnas para "rondín automático".
 *
 * La hora oficial es registrado_en, que pone el servidor. La del teléfono
 * se puede cambiar; la del servidor no.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rondines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('punto_control_id')->constrained('puntos_control')->cascadeOnDelete();
            $table->foreignId('contrato_id')->constrained('contratos');
            $table->foreignId('vigilador_id')->constrained('users');
            $table->decimal('latitud', 10, 7);
            $table->decimal('longitud', 10, 7);
            $table->unsignedSmallInteger('precision_m');
            $table->unsignedSmallInteger('distancia_m');
            // Dos archivos en el disco privado: la original (evidencia) y la
            // copia con la franja de datos (la que se muestra).
            $table->string('foto_original_path');
            $table->string('foto_path');
            // Huella de la foto original: la misma foto no se acepta dos veces.
            $table->char('foto_sha256', 64)->unique();
            $table->dateTime('registrado_en');
            $table->timestamps();

            $table->index(['punto_control_id', 'registrado_en']);
            $table->index(['zona_id', 'registrado_en']);
        });

        Schema::create('incidentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('contrato_id')->constrained('contratos');
            $table->foreignId('vigilador_id')->constrained('users');
            $table->string('tipo', 30);
            $table->text('nota')->nullable();
            // En un incidente la ubicación es informativa: no se rechaza el
            // reporte por un GPS impreciso.
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->unsignedSmallInteger('precision_m')->nullable();
            $table->string('foto_original_path');
            $table->string('foto_path');
            $table->char('foto_sha256', 64)->unique();
            $table->dateTime('registrado_en');
            $table->timestamps();

            $table->index(['zona_id', 'registrado_en']);
        });

        // Cada enlace público del reporte queda registrado para poder anularlo.
        Schema::create('reportes_compartidos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('creado_por')->constrained('users');
            $table->date('desde');
            $table->date('hasta');
            $table->dateTime('expira_en');
            $table->dateTime('revocado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_compartidos');
        Schema::dropIfExists('incidentes');
        Schema::dropIfExists('rondines');
    }
};
