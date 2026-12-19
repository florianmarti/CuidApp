<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un punto del predio por el que el guardia debe pasar cada cierto tiempo.
 * Es un círculo: centro (latitud, longitud) y radio en metros.
 */
class PuntoControl extends Model
{
    protected $table = 'puntos_control';

    protected $fillable = ['nombre', 'latitud', 'longitud', 'radio_metros', 'frecuencia_minutos', 'activo'];

    protected $casts = [
        'latitud' => 'float',
        'longitud' => 'float',
        'radio_metros' => 'integer',
        'frecuencia_minutos' => 'integer',
        'activo' => 'boolean',
    ];

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function rondines(): HasMany
    {
        return $this->hasMany(Rondin::class);
    }

    /** Metros desde una coordenada hasta el centro del punto. */
    public function distanciaDesde(float $latitud, float $longitud): float
    {
        return Geo::distanciaMetros($latitud, $longitud, $this->latitud, $this->longitud);
    }

    /** Distancia máxima aceptada: el radio más el margen por error del GPS. */
    public function distanciaMaximaAceptada(): int
    {
        return $this->radio_metros + (int) config('cuidapp.rondines.margen_m');
    }
}
