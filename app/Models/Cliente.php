<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quien contrata el servicio de vigilancia. */
class Cliente extends Model
{
    protected $fillable = ['nombre', 'empresa', 'telefono', 'correo', 'user_id', 'solicitud_demo_id', 'notas'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function solicitudDemo()
    {
        return $this->belongsTo(SolicitudDemo::class);
    }

    public function contratosServicio()
    {
        return $this->hasMany(ContratoServicio::class)->latest('inicio');
    }

    public function contratoVigente(): ?ContratoServicio
    {
        return $this->contratosServicio->firstWhere(fn (ContratoServicio $c) => $c->estado !== 'terminado');
    }
}
