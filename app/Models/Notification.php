<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso interno de CuidApp (la campanita del dashboard).
 *
 * Ojo: esta tabla se llama "notifications" igual que la de Laravel, pero es
 * nuestra propia tabla. Por eso siempre la consultamos por user_id y nunca
 * con $user->notifications() (ese método es de Laravel y apunta a otra cosa).
 */
class Notification extends Model
{
    protected $fillable = ['user_id', 'contrato_id', 'message', 'read', 'data'];

    protected $casts = [
        'read' => 'boolean',
        // "data" guarda datos estructurados, por ejemplo ['document_id' => 12].
        // Así no hace falta sacar el id del texto del mensaje con una regex.
        'data' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Crea el mismo aviso para todos los administradores.
     */
    public static function notifyAdmins(string $message, array $attributes = []): void
    {
        User::where('role', 'admin')->pluck('id')->each(function ($adminId) use ($message, $attributes) {
            static::create(array_merge($attributes, [
                'user_id' => $adminId,
                'message' => $message,
                'read' => false,
            ]));
        });
    }
}
