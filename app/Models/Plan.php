<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuota mensual de una zona.
 */
class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = ['cuota_centavos', 'dia_limite_pago', 'dias_gracia', 'activo'];

    protected $casts = [
        'cuota_centavos' => 'integer',
        'dia_limite_pago' => 'integer',
        'dias_gracia' => 'integer',
        'activo' => 'boolean',
    ];

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }
}
