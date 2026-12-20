<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * El tiempo que un guardia estuvo en el predio. Abierto = fin_en vacío.
 * Los datos los pone el servidor (ver App\Services\Turnos\ControlDeTurnos).
 */
class Turno extends Model
{
    protected $guarded = ['*'];

    protected $casts = [
        'inicio_en' => 'datetime',
        'relevo_programado_en' => 'datetime',
        'fin_en' => 'datetime',
        'aviso_retraso_15_en' => 'datetime',
        'aviso_retraso_2h_en' => 'datetime',
        'entrada_latitud' => 'float',
        'entrada_longitud' => 'float',
    ];

    public const MOTIVOS = [
        'relevo' => 'Relevo',
        'admin' => 'Cerrado por el administrador',
    ];

    public function scopeAbiertos(Builder $query): Builder
    {
        return $query->whereNull('fin_en');
    }

    public function abierto(): bool
    {
        return $this->fin_en === null;
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function vigilador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vigilador_id');
    }

    /** Relevos en los que este turno es el saliente (normalmente uno). */
    public function relevosSalientes(): HasMany
    {
        return $this->hasMany(Relevo::class, 'turno_saliente_id');
    }

    /** El relevo en curso: el que entra ya llegó y el turno todavía no pasa. */
    public function relevoEnCurso(): HasOne
    {
        return $this->hasOne(Relevo::class, 'turno_saliente_id')->whereIn('estado', Relevo::EN_CURSO);
    }

    /** Minutos de retraso del relevo respecto a la hora programada (0 si aún no toca). */
    public function minutosDeRetraso(): int
    {
        return max(0, (int) floor($this->relevo_programado_en->diffInMinutes(now(), false)));
    }
}
