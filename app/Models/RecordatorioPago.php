<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecordatorioPago extends Model
{
    public const PREVIO = 'previo';
    public const VENCIMIENTO = 'vencimiento';
    public const MORA = 'mora';

    protected $table = 'recordatorios_pago';

    protected $fillable = ['cargo_id', 'tipo', 'enviado_el'];

    protected $casts = ['enviado_el' => 'datetime'];

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }
}
