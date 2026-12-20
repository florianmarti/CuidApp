<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cambio cara a cara entre dos guardias. Empieza con el toque del entrante
 * ("Llegué para el relevo") y termina con el del saliente ("Entregar turno").
 *
 * diferencia_min = realizado_en - programado_en:
 * - positivo: el entrante llegó tarde; esos minutos van a su cargo y a favor
 *   del saliente, que se quedó de más.
 * - negativo: el entrante llegó antes; van a su favor y a cargo del saliente.
 */
class Relevo extends Model
{
    protected $guarded = ['*'];

    protected $casts = [
        'programado_en' => 'datetime',
        'llegada_en' => 'datetime',
        'entrega_en' => 'datetime',
        'realizado_en' => 'datetime',
        'confirmado_por_saliente' => 'boolean',
        'diferencia_min' => 'integer',
    ];

    public function scopeEsperando(Builder $query): Builder
    {
        return $query->where('estado', 'esperando');
    }

    public function scopeHechos(Builder $query): Builder
    {
        return $query->where('estado', 'hecho');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function saliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saliente_id');
    }

    public function entrante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entrante_id');
    }

    public function turnoSaliente(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turno_saliente_id');
    }

    /** "12 min tarde", "5 min antes" o "a tiempo". */
    public function diferenciaTexto(): string
    {
        $d = (int) $this->diferencia_min;

        return match (true) {
            $d > 0 => "{$d} min tarde",
            $d < 0 => abs($d).' min antes',
            default => 'a tiempo',
        };
    }
}
