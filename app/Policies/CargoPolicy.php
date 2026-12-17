<?php

namespace App\Policies;

use App\Models\Cargo;
use App\Models\User;

class CargoPolicy
{
    /**
     * Ver un cargo: un vecino de esa casa, el comité de la zona o un admin.
     */
    public function view(User $user, Cargo $cargo): bool
    {
        return $cargo->casa->zona->gestionadaPor($user)
            || $cargo->casa->vecinos()->whereKey($user->id)->exists();
    }

    /**
     * Pagar en línea: un vecino de esa casa, y solo si sigue pendiente.
     */
    public function pagar(User $user, Cargo $cargo): bool
    {
        return $cargo->estaPendiente()
            && $cargo->casa->vecinos()->whereKey($user->id)->exists();
    }
}
