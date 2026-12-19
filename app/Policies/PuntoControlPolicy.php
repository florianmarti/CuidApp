<?php

namespace App\Policies;

use App\Models\Contrato;
use App\Models\PuntoControl;
use App\Models\User;

/**
 * ¿Quién puede registrar un rondín en un punto?
 *
 * Tres condiciones, todas en el servidor:
 * 1. Que sea un vigilador activo con su expediente completo.
 * 2. Que tenga un contrato vigente en el predio de ese punto.
 * 3. Que el punto esté activo.
 * Si cualquiera falla, la respuesta es 403 aunque el botón se vea en pantalla.
 */
class PuntoControlPolicy
{
    public function registrarRondin(User $user, PuntoControl $punto): bool
    {
        return $punto->activo
            && $user->puedeHacerRondines()
            && $user->contratoVigenteEn($punto->zona_id) instanceof Contrato;
    }
}
