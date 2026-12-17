<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Adeudo de una casa por un mes.
 *
 * Solo guardamos tres estados: pendiente, pagado y cancelado. "Vencido" y
 * "en mora" no se guardan: se calculan con la fecha de hoy. Si los
 * guardáramos, habría que tener un proceso actualizándolos cada noche y
 * podrían quedar desfasados.
 */
class Cargo extends Model
{
    public const PENDIENTE = 'pendiente';
    public const PAGADO = 'pagado';
    public const CANCELADO = 'cancelado';

    protected $fillable = ['plan_id', 'periodo', 'concepto', 'monto_centavos', 'vence_el'];

    protected $casts = [
        'monto_centavos' => 'integer',
        'vence_el' => 'date',
        'pagado_el' => 'datetime',
    ];

    public function casa(): BelongsTo
    {
        return $this->belongsTo(Casa::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function pagadoCentavos(): int
    {
        return (int) $this->pagos()->sum('monto_centavos');
    }

    public function restanteCentavos(): int
    {
        return max(0, $this->monto_centavos - $this->pagadoCentavos());
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    public function estaVencido(?CarbonInterface $hoy = null): bool
    {
        $hoy ??= now();

        return $this->estaPendiente() && $hoy->startOfDay()->gt($this->vence_el);
    }

    public function enMora(?CarbonInterface $hoy = null): bool
    {
        $hoy ??= now();
        $gracia = $this->plan?->dias_gracia ?? 0;

        return $this->estaPendiente() && $hoy->startOfDay()->gt($this->vence_el->copy()->addDays($gracia));
    }

    /**
     * Texto para mostrar al vecino o al comité.
     */
    public function estadoVisible(?CarbonInterface $hoy = null): string
    {
        return match (true) {
            $this->estado === self::PAGADO => 'Pagado',
            $this->estado === self::CANCELADO => 'Cancelado',
            $this->enMora($hoy) => 'En mora',
            $this->estaVencido($hoy) => 'Vencido',
            default => 'Pendiente',
        };
    }
}
