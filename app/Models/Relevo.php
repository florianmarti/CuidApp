<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cambio cara a cara entre dos guardias:
 * 1. el que entra toca "Llegué para el relevo" (esa hora mide si llegó tarde),
 * 2. el que sale entrega su reporte de novedades ("Entregar turno"),
 * 3. el que entra lo acepta y el turno pasa a él. Si no lo acepta, o si
 *    recibe sin reporte, decide el admin.
 *
 * diferencia_min = llegada_en - programado_en:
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
        'reporte_con_novedades' => 'boolean',
        'reporte_en' => 'datetime',
        'aceptado_en' => 'datetime',
        'rechazado_en' => 'datetime',
        'autorizado_en' => 'datetime',
        'aviso_sin_reporte_en' => 'datetime',
        'fuera_de_horario' => 'boolean',
        'cuenta_en_balance' => 'boolean',
    ];

    /** Estados en los que el relevo sigue en curso (el que sale sigue a cargo). */
    public const EN_CURSO = ['esperando_reporte', 'esperando_aceptacion', 'rechazado', 'pide_autorizacion'];

    public const ESTADOS = [
        'esperando_reporte' => 'Esperando reporte',
        'esperando_aceptacion' => 'Esperando aceptación',
        'rechazado' => 'Entrega rechazada',
        'pide_autorizacion' => 'Pide autorización',
        'hecho' => 'Hecho',
        'cancelado' => 'Cancelado',
    ];

    public function scopeEnCurso(Builder $query): Builder
    {
        return $query->whereIn('estado', self::EN_CURSO);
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

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por_id');
    }

    public function reportePor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporte_por_id');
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
