<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Algo que el guardia vio durante su turno. Igual que Rondin, solo se crea
 * desde su servicio (RegistradorIncidentes).
 */
class Incidente extends Model
{
    public const TIPOS = [
        'persona_sospechosa' => 'Persona sospechosa',
        'dano' => 'Daño',
        'intento_robo' => 'Intento de robo',
        'otro' => 'Otro',
    ];

    protected $table = 'incidentes';

    protected $guarded = ['*'];

    protected $casts = [
        'latitud' => 'float',
        'longitud' => 'float',
        'registrado_en' => 'datetime',
    ];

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

    public function tipoLegible(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
