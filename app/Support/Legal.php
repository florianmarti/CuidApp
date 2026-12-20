<?php

namespace App\Support;

/**
 * El aviso de privacidad y los términos solo se muestran cuando el .env
 * tiene los datos del responsable. Sin ellos, las páginas no existen
 * y el pie no las enlaza.
 */
class Legal
{
    public static function listo(): bool
    {
        $legal = config('cuidapp.legal', []);

        return filled($legal['responsable'] ?? null)
            && filled($legal['domicilio'] ?? null)
            && filled($legal['correo'] ?? null);
    }
}
