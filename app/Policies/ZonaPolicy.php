<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Zona;

class ZonaPolicy
{
    /**
     * Ver y operar la cobranza de una zona: quien la registró (el comité) o un admin.
     */
    public function gestionarCobranza(User $user, Zona $zona): bool
    {
        return $zona->gestionadaPor($user);
    }
}
