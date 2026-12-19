<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Un enlace público al reporte de un predio. La firma de la URL impide que
 * alguien cambie el periodo o el predio; este registro permite anularlo
 * antes de que caduque.
 */
class ReporteCompartido extends Model
{
    protected $table = 'reportes_compartidos';

    protected $guarded = ['*'];

    protected $casts = [
        'desde' => 'date',
        'hasta' => 'date',
        'expira_en' => 'datetime',
        'revocado_en' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function vigente(): bool
    {
        return $this->revocado_en === null && $this->expira_en->isFuture();
    }

    /** URL firmada que caduca junto con el enlace. */
    public function url(string $ruta = 'reportes.publico', array $parametros = []): string
    {
        return URL::temporarySignedRoute($ruta, $this->expira_en, ['reporte' => $this->uuid] + $parametros);
    }
}
