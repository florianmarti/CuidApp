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

    /** 'diurno' o 'nocturno', en minúsculas (en la base se guardan con mayúscula). */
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
}
