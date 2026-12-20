<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuando el admin termina una asignación antes de tiempo queda el motivo y
 * quién la terminó. Las que vencen solas por fecha no llenan estos datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->string('motivo_fin', 500)->nullable();
            $table->foreignId('terminado_por_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('terminado_por_id');
            $table->dropColumn('motivo_fin');
        });
    }
};
