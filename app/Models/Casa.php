<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Cashier\Billable;

/**
 * Una casa dentro de una zona. Es quien paga: por eso usa el trait Billable de
 * Laravel Cashier, que le da un "cliente" en Stripe (stripe_id).
 */
class Casa extends Model
{
    use Billable;

    protected $fillable = ['calle', 'numero', 'interior', 'referencia', 'activa'];

    protected $casts = [
        'activa' => 'boolean',
        'trial_ends_at' => 'datetime',
    ];

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function vecinos(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('es_titular')->withTimestamps();
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function titular(): ?User
    {
        return $this->vecinos->firstWhere('pivot.es_titular', true) ?? $this->vecinos->first();
    }

    public function direccion(): string
    {
        $texto = $this->calle.' '.$this->numero;

        return $this->interior !== '' ? $texto.' int. '.$this->interior : $texto;
    }

    /**
     * Saldo pendiente: lo que suman los cargos sin pagar menos lo abonado a ellos.
     */
    public function saldoPendienteCentavos(): int
    {
        return $this->cargos()
            ->where('estado', Cargo::PENDIENTE)
            ->get()
            ->sum(fn (Cargo $cargo) => $cargo->restanteCentavos());
    }

    // Datos que Cashier manda a Stripe al crear el cliente.
    public function stripeName(): ?string
    {
        return $this->zona?->name.' · '.$this->direccion();
    }

    public function stripeEmail(): ?string
    {
        return $this->titular()?->email;
    }

    public function stripePhone(): ?string
    {
        return $this->titular()?->phone_number;
    }

    public function stripeAddress(): ?array
    {
        return null;
    }

    public function stripePreferredLocales(): array
    {
        return ['es-419'];
    }
}
