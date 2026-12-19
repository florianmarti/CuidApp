<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zona extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'user_id'];

    protected $casts = ['es_demo' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'zona_id');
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
}
