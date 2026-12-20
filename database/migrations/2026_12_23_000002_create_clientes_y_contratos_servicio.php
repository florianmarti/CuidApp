<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El cliente (quien contrata el servicio) y su contrato de servicio, con los
 * predios que cubre. La cuota es solo un dato: cobrar llega con la Fase 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('empresa')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('correo')->nullable();
            // Su cuenta en CuidApp, si ya tiene una (por ejemplo, el dueño de un predio).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('solicitud_demo_id')->nullable()->constrained('solicitudes_demo')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('contratos_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            // 24x24 | Diurno | Nocturno
            $table->string('modalidad', 20);
            $table->date('inicio');
            $table->date('fin')->nullable();
            $table->decimal('cuota_mensual', 10, 2)->nullable();
            $table->text('notas')->nullable();
            // activo | pausado | terminado
            $table->string('estado', 15)->default('activo');
            $table->string('motivo_fin', 500)->nullable();
            $table->foreignId('terminado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contrato_servicio_zona', function (Blueprint $table) {
            $table->foreignId('contrato_servicio_id')->constrained('contratos_servicio')->cascadeOnDelete();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->primary(['contrato_servicio_id', 'zona_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrato_servicio_zona');
        Schema::dropIfExists('contratos_servicio');
        Schema::dropIfExists('clientes');
    }
};
