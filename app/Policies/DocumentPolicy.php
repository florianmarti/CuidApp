<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Los documentos (INE, comprobante, antecedentes, selfie) son datos personales.
 * Solo los ve su dueño o un administrador.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $user->role === 'admin' || (int) $document->user_id === (int) $user->id;
    }
}
