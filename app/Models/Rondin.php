<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un paso real del guardia por un punto de control, con foto y ubicación.
 *
 * No es "fillable": se crea solo en RegistradorRondines, que antes valida
 * distancia, precisión y foto. Así ningún formulario puede inventar uno.
 */
class Rondin extends Model
{
    protected $table = 'rondines';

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

    public function puntoControl(): BelongsTo
    {
        return $this->belongsTo(PuntoControl::class);
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function vigilador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vigilador_id');
    }
}
