<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zona extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'user_id', 'hora_relevo'];

    protected $casts = ['es_demo' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'zona_id');
    }

    public function contratosServicio()
    {
        return $this->belongsToMany(ContratoServicio::class, 'contrato_servicio_zona');
    }

    public function puntosControl()
    {
        return $this->hasMany(PuntoControl::class)->orderBy('nombre');
    }

    public function rondines()
    {
        return $this->hasMany(Rondin::class);
    }

    public function incidentes()
    {
        return $this->hasMany(Incidente::class);
    }

    public function turnos()
    {
        return $this->hasMany(Turno::class);
    }

    /** El turno abierto del predio (quién está en la zona ahora), si hay. */
    public function turnoAbierto()
    {
        return $this->hasOne(Turno::class)->whereNull('fin_en')->latestOfMany('inicio_en');
    }

    public function relevos()
    {
        return $this->hasMany(Relevo::class);
    }

    /** Hora del relevo diario, "HH:MM" (por defecto 07:00). */
    public function horaRelevo(): string
    {
        return preg_match('/^\d{2}:\d{2}$/', (string) $this->hora_relevo) ? $this->hora_relevo : '07:00';
    }
}
