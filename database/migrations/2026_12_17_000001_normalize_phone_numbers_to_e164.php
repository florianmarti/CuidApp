<?php

use App\Support\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos: pasa los teléfonos guardados como "(555) 123 4567" al
 * formato +525551234567. Los que no se pueden interpretar se dejan como están
 * y se listan en el log para revisarlos a mano.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('phone_number')->orderBy('id')
            ->each(function ($user) {
                $normalized = PhoneNumber::normalize($user->phone_number);

                if ($normalized === null) {
                    logger()->warning("Teléfono sin normalizar para el usuario {$user->id}");

                    return;
                }

                $taken = DB::table('users')->where('phone_number', $normalized)->where('id', '!=', $user->id)->exists();

                if (! $taken && $normalized !== $user->phone_number) {
                    DB::table('users')->where('id', $user->id)->update(['phone_number' => $normalized]);
                }
            });
    }

    public function down(): void
    {
        DB::table('users')->where('phone_number', 'like', '+52%')->orderBy('id')
            ->each(function ($user) {
                $d = substr($user->phone_number, 3);
                DB::table('users')->where('id', $user->id)->update([
                    'phone_number' => '('.substr($d, 0, 3).') '.substr($d, 3, 3).' '.substr($d, 6, 4),
                ]);
            });
    }
};
