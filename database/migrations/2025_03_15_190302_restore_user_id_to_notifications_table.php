<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasColumn('notifications', 'user_id')) {
                // Verificar si la clave foránea ya existe
                $foreignKeyExists = DB::selectOne(
                    "SELECT CONSTRAINT_NAME
                     FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                     WHERE TABLE_NAME = 'notifications'
                     AND COLUMN_NAME = 'user_id'
                     AND REFERENCED_TABLE_NAME = 'users'
                     AND REFERENCED_COLUMN_NAME = 'id'"
                );

                if (!$foreignKeyExists) {
                    $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                }
            } else {
                $table->unsignedBigInteger('user_id')->after('id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
