<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las tablas ubicaciones y emergencias (marzo 2025) nunca tuvieron modelo ni
 * uso. Las reemplazan rondines e incidentes, que guardan punto, contrato,
 * precisión y foto.
 *
 * Solo se borran si están vacías: si alguien llegó a guardar datos, la
 * migración no los toca y deja un aviso en la consola.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['ubicaciones', 'emergencias'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            if (DB::table($tabla)->exists()) {
                echo "  Aviso: la tabla {$tabla} tiene datos; no se borró.\n";

                continue;
            }

            Schema::drop($tabla);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('ubicaciones')) {
            Schema::create('ubicaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vigilador_id')->constrained('users')->onDelete('cascade');
                $table->float('latitude');
                $table->float('longitude');
                $table->dateTime('timestamp');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('emergencias')) {
            Schema::create('emergencias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vigilador_id')->constrained('users')->onDelete('cascade');
                $table->dateTime('timestamp');
                $table->enum('status', ['pending', 'resolved'])->default('pending');
                $table->timestamps();
            });
        }
    }
};
