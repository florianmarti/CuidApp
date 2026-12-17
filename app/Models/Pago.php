<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un pago recibido. Viene de Stripe (tarjeta o SPEI) o lo registra el comité
 * a mano (efectivo o transferencia directa, con comprobante).
 */
class Pago extends Model
{
    public const METODOS = [
        'stripe' => 'En línea (tarjeta o SPEI)',
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia directa',
    ];

    // Disco privado: los comprobantes no deben verse sin iniciar sesión.
    public const DISCO_COMPROBANTES = 'local';

    protected $fillable = [
        'monto_centavos', 'metodo', 'referencia', 'notas', 'pagado_el',
        'stripe_checkout_session_id', 'stripe_payment_intent_id',
    ];

    protected $casts = [
        'monto_centavos' => 'integer',
        'pagado_el' => 'datetime',
    ];

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function casa(): BelongsTo
    {
        return $this->belongsTo(Casa::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function metodoVisible(): string
    {
        return self::METODOS[$this->metodo] ?? $this->metodo;
    }
}
