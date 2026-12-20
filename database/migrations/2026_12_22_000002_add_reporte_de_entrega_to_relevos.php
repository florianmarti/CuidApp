<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega con reporte.
 *
 * El turno pasa al que entra solo cuando acepta el reporte del que sale (o
 * cuando el admin autoriza la entrega). Desde ese momento lo que pase en el
 * predio es responsabilidad del que entró.
 *
 * Estados del relevo: esperando_reporte → esperando_aceptacion → hecho,
 * con desvíos a rechazado o pide_autorizacion (decide el admin), y
 * cancelado si el admin cierra el turno del que sale.
 *
 * Un relevo hecho más de 2 horas antes de la hora queda "fuera de horario" y
 * no cuenta en el balance, salvo que el admin lo valide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relevos', function (Blueprint $table) {
            // Reporte de entrega: lo escribe el que sale (o el que entra si
            // recibe sin reporte con autorización del admin).
            $table->boolean('reporte_con_novedades')->nullable();
            $table->text('reporte_texto')->nullable();
            $table->string('reporte_foto_path')->nullable();
            $table->string('reporte_foto_original_path')->nullable();
            $table->foreignId('reporte_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reporte_en')->nullable();

            // El que entra acepta la entrega (en un punto).
            $table->dateTime('aceptado_en')->nullable();
            $table->decimal('aceptacion_latitud', 10, 7)->nullable();
            $table->decimal('aceptacion_longitud', 10, 7)->nullable();
            $table->unsignedSmallInteger('aceptacion_precision_m')->nullable();

            // O no la acepta: decide el admin.
            $table->text('rechazo_motivo')->nullable();
            $table->dateTime('rechazado_en')->nullable();
            $table->foreignId('autorizado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('autorizado_en')->nullable();
            $table->string('nota_admin', 500)->nullable();

            // Aviso de "llegó el relevo y no hay reporte" ya enviado.
            $table->dateTime('aviso_sin_reporte_en')->nullable();

            $table->boolean('fuera_de_horario')->default(false);
            $table->boolean('cuenta_en_balance')->default(true);
        });

        DB::table('relevos')->where('estado', 'esperando')->update(['estado' => 'esperando_reporte']);

        // Relevos ya guardados más de 2 horas antes de la hora (pruebas).
        DB::table('relevos')->where('estado', 'hecho')->where('diferencia_min', '<', -120)
            ->update(['fuera_de_horario' => true, 'cuenta_en_balance' => false]);
    }

    public function down(): void
    {
        DB::table('relevos')->where('estado', 'esperando_reporte')->update(['estado' => 'esperando']);

        Schema::table('relevos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reporte_por_id');
            $table->dropConstrainedForeignId('autorizado_por_id');
            $table->dropColumn([
                'reporte_con_novedades', 'reporte_texto', 'reporte_foto_path', 'reporte_foto_original_path', 'reporte_en',
                'aceptado_en', 'aceptacion_latitud', 'aceptacion_longitud', 'aceptacion_precision_m',
                'rechazo_motivo', 'rechazado_en', 'autorizado_en', 'nota_admin', 'aviso_sin_reporte_en',
                'fuera_de_horario', 'cuenta_en_balance',
            ]);
        });
    }
};
