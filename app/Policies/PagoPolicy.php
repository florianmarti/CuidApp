<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\User;

class PagoPolicy
{
    /**
     * Ver el comprobante: el comité de la zona, un admin o un vecino de esa casa.
     */
    public function verComprobante(User $user, Pago $pago): bool
    {
        $casa = $pago->casa;

        return $casa->zona->gestionadaPor($user)
            || $casa->vecinos()->whereKey($user->id)->exists();
    }
}
