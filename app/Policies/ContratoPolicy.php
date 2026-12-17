<?php

namespace App\Policies;

use App\Models\Contrato;
use App\Models\User;

/**
 * Reglas de autorización para contratos.
 *
 * Una Policy responde "¿este usuario puede hacer esto con ESTE registro?".
 * El middleware solo dice quién entra a una ruta; la Policy revisa que el
 * contrato sea realmente suyo. Sin esto, cualquiera con sesión podía aceptar
 * contratos ajenos cambiando el número en la URL (IDOR).
 */
class ContratoPolicy
{
    /**
     * Aceptar o rechazar una oferta: solo el vigilador al que se le ofreció
     * y solo mientras la oferta sigue abierta.
     */
    public function respond(User $user, Contrato $contrato): bool
    {
        return $user->role === 'vigilador'
            && (int) $contrato->vigilador_id === (int) $user->id
            && $contrato->status === 'offered';
    }

    /**
     * Marcar "estoy trabajando": solo el vigilador del contrato, y solo si
     * el contrato está activo.
     */
    public function toggleWorking(User $user, Contrato $contrato): bool
    {
        return $user->role === 'vigilador'
            && (int) $contrato->vigilador_id === (int) $user->id
            && $contrato->status === 'active';
    }
}
