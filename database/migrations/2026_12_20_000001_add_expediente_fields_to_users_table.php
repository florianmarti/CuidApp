<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos del expediente del guardia:
 * - sobrenombre: lo que se estampa en sus fotos (si está vacío, se usa su nombre).
 * - contacto de emergencia: a quién llamar si le pasa algo durante el turno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sobrenombre', 40)->nullable();
            $table->string('contacto_emergencia_nombre')->nullable();
            $table->string('contacto_emergencia_telefono', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sobrenombre', 'contacto_emergencia_nombre', 'contacto_emergencia_telefono']);
        });
    }
};
