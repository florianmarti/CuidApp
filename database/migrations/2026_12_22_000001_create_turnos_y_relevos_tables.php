<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turnos y relevos.
 *
 * Un turno es el tiempo que un guardia estuvo en el predio: empieza cuando
 * marca su entrada cerca de un punto y termina cuando lo releva el siguiente
 * (o cuando el admin lo cierra con un motivo). El guardia no puede cerrarlo.
 *
 * Un relevo es el cambio cara a cara entre dos guardias. Guarda la hora en
 * que tocaba (programado_en), la hora real (realizado_en) y la diferencia en
 * minutos, para que la tardanza de uno no se le cobre al otro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zonas', function (Blueprint $table) {
            // Hora del relevo diario en hora de Ciudad de México (HH:MM).
            $table->string('hora_relevo', 5)->default('07:00');
        });

        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('vigilador_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('inicio_en');
            // Cuándo toca el siguiente relevo. Se calcula al abrir el turno.
            $table->dateTime('relevo_programado_en');
            $table->dateTime('fin_en')->nullable();
            // relevo | admin
            $table->string('motivo_fin', 20)->nullable();
            $table->string('nota_cierre', 500)->nullable();
            $table->foreignId('cerrado_por_id')->nullable()->constrained('users')->nullOnDelete();
            // Dónde marcó la entrada (en un relevo, dónde marcó su llegada).
            $table->foreignId('entrada_punto_id')->nullable()->constrained('puntos_control')->nullOnDelete();
            $table->decimal('entrada_latitud', 10, 7)->nullable();
            $table->decimal('entrada_longitud', 10, 7)->nullable();
            $table->unsignedSmallInteger('entrada_precision_m')->nullable();
            // Avisos de "el relevo no ha llegado" ya enviados (para no repetirlos).
            $table->dateTime('aviso_retraso_15_en')->nullable();
            $table->dateTime('aviso_retraso_2h_en')->nullable();
            $table->timestamps();

            $table->index(['zona_id', 'fin_en']);
            $table->index(['vigilador_id', 'fin_en']);
        });

        Schema::create('relevos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('turno_saliente_id')->constrained('turnos')->cascadeOnDelete();
            $table->foreignId('turno_entrante_id')->nullable()->constrained('turnos')->nullOnDelete();
            $table->foreignId('contrato_entrante_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('saliente_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('entrante_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('programado_en');
            // Toque del entrante: "Llegué para el relevo".
            $table->dateTime('llegada_en');
            $table->foreignId('llegada_punto_id')->nullable()->constrained('puntos_control')->nullOnDelete();
            $table->decimal('llegada_latitud', 10, 7);
            $table->decimal('llegada_longitud', 10, 7);
            $table->unsignedSmallInteger('llegada_precision_m');
            // Toque del saliente: "Entregar turno". Vacío si no confirmó.
            $table->dateTime('entrega_en')->nullable();
            $table->decimal('entrega_latitud', 10, 7)->nullable();
            $table->decimal('entrega_longitud', 10, 7)->nullable();
            $table->unsignedSmallInteger('entrega_precision_m')->nullable();
            // esperando | hecho
            $table->string('estado', 20)->default('esperando');
            $table->boolean('confirmado_por_saliente')->default(false);
            $table->dateTime('realizado_en')->nullable();
            // realizado_en - programado_en. Positivo: el entrante llegó tarde.
            $table->integer('diferencia_min')->nullable();
            $table->timestamps();

            $table->index(['zona_id', 'estado']);
            $table->index('realizado_en');
        });

        // Desde ahora "en la zona" = tener un turno abierto. El switch viejo
        // se podía prender sin estar en el predio, así que todos empiezan
        // fuera y marcan su entrada en Mi turno.
        DB::table('contratos')->update(['is_working' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('relevos');
        Schema::dropIfExists('turnos');
        Schema::table('zonas', function (Blueprint $table) {
            $table->dropColumn('hora_relevo');
        });
    }
};
