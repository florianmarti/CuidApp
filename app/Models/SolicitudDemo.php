<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una persona que pidió ver CuidApp desde la portada.
 */
class SolicitudDemo extends Model
{
    protected $table = 'solicitudes_demo';

    protected $fillable = ['nombre', 'empresa', 'perfil', 'telefono', 'email', 'guardias', 'mensaje'];

    protected $casts = ['atendida' => 'boolean'];

    public const PERFILES = [
        'empresa_seguridad' => 'Empresa de seguridad',
        'dueno_predio' => 'Dueño o administrador de un predio',
        'otro' => 'Otro',
    ];

    public const GUARDIAS = ['1-5', '6-20', '21-50', 'más de 50'];

    public function cliente()
    {
        return $this->hasOne(Cliente::class);
    }

    public function perfilTexto(): string
    {
        return self::PERFILES[$this->perfil] ?? $this->perfil;
    }
}
