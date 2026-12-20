<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * En México el documento es la INE, la licencia de conducir o el pasaporte, no el "DNI".
 * Solo cambia el nombre del tipo; los archivos y su estado de verificación no se tocan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('documents')->where('type', 'DNI')->update(['type' => 'Identificación oficial']);
    }

    public function down(): void
    {
        DB::table('documents')->where('type', 'Identificación oficial')->update(['type' => 'DNI']);
    }
};
