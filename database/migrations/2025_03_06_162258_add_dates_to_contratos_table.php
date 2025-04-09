<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('contratos', function (Blueprint $table) {
            if (!Schema::hasColumn('contratos', 'start_date')) {
                $table->date('start_date')->nullable()->after('vigilador_id');
            }
            if (!Schema::hasColumn('contratos', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
        });
    }

    public function down()
    {
        Schema::table('contratos', function (Blueprint $table) {
            if (Schema::hasColumn('contratos', 'start_date')) {
                $table->dropColumn('start_date');
            }
            if (Schema::hasColumn('contratos', 'end_date')) {
                $table->dropColumn('end_date');
            }
        });
    }
};
