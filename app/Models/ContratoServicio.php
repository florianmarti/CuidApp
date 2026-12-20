<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * El contrato de servicio con el cliente: qué predios se cuidan, con qué
 * modalidad, desde cuándo y por cuánto al mes. No es la asignación de un
 * guardia (esa es App\Models\Contrato, "Guardias asignados").
 */
class ContratoServicio extends Model
{
    protected $table = 'contratos_servicio';

    protected $fillable = ['modalidad', 'inicio', 'fin', 'cuota_mensual', 'notas', 'estado'];

    protected $casts = [
        'inicio' => 'date',
        'fin' => 'date',
        'cuota_mensual' => 'decimal:2',
    ];

    public const ESTADOS = [
        'activo' => 'Activo',
        'pausado' => 'Pausado',
        'terminado' => 'Terminado',
    ];

    public const MODALIDADES = [
        '24x24' => '24x24 con dos guardias que se relevan',
        'Diurno' => 'Diurno (07:00 a 19:00)',
        'Nocturno' => 'Nocturno (19:00 a 07:00)',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function zonas()
    {
        return $this->belongsToMany(Zona::class, 'contrato_servicio_zona');
    }

    public function terminadoPor()
    {
        return $this->belongsTo(User::class, 'terminado_por_id');
    }

    public function scopeVigentes($query)
    {
        return $query->whereIn('estado', ['activo', 'pausado']);
    }

    /** Cuántos guardias pide la modalidad por predio. */
    public function guardiasPorPredio(): int
    {
        return $this->modalidad === '24x24' ? 2 : 1;
    }
}
