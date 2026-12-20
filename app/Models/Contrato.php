<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contrato extends Model
{
    use HasFactory;

    protected $fillable = [
        'zona_id',
        'vigilador_id',
        'start_date',
        'end_date',
        'type',
        'status',
        'is_working',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_working' => 'boolean',
    ];

    /**
     * Contratos que hoy autorizan a un guardia a trabajar en su predio:
     * activos y con la fecha de hoy entre el inicio y el fin.
     */
    public function scopeVigente($query)
    {
        return $query->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()));
    }

    /** Tipos de contrato que se pueden pedir u ofrecer. */
    public const TIPOS = [
        '24x24' => '24x24 (24 horas, relevo diario)',
        'Diurno' => 'Diurno (07:00 a 19:00)',
        'Nocturno' => 'Nocturno (19:00 a 07:00)',
    ];

    /** Cada cuántas horas hay relevo: 24 en los turnos 24x24, 12 en los demás. */
    public function horasPorTurno(): int
    {
        return $this->tipoNormalizado() === '24x24' ? 24 : 12;
    }

    /** 'diurno', 'nocturno' o '24x24', en minúsculas (en la base se guardan con mayúscula). */
    public function tipoNormalizado(): string
    {
        return mb_strtolower((string) $this->type);
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }
    public function vigilador()
    {
        return $this->belongsTo(User::class, 'vigilador_id');
    }

    public function terminadoPor()
    {
        return $this->belongsTo(User::class, 'terminado_por_id');
    }

    /** Solicitudes y ofertas que nadie ha aceptado: se pueden borrar sin perder historial. */
    public function sePuedeBorrar(): bool
    {
        return in_array($this->status, ['pending', 'offered', 'rejected'], true);
    }

    /** Lo que el admin puede editar o terminar: ofertas y asignaciones activas. */
    public function sePuedeEditar(): bool
    {
        return in_array($this->status, ['offered', 'active'], true);
    }
}
