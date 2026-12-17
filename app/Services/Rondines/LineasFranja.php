<?php

namespace App\Services\Rondines;

use App\Models\User;
use Carbon\CarbonInterface;

/** Arma el texto de la franja que se imprime en cada foto. */
class LineasFranja
{
    /** @return list<string> */
    public static function para(
        User $vigilador,
        CarbonInterface $hora,
        ?float $latitud,
        ?float $longitud,
        ?int $precision,
        string $lugar,
    ): array {
        $local = $hora->copy()->setTimezone(config('cuidapp.zona_horaria'));

        $ubicacion = $latitud !== null && $longitud !== null
            ? sprintf('%.5f, %.5f', $latitud, $longitud).($precision !== null ? ' · ±'.$precision.' m' : '')
            : 'Ubicación no disponible';

        return [
            'Guardia: '.$vigilador->nombreParaFoto(),
            $local->format('d/m/Y H:i').' (hora de '.config('cuidapp.zona_horaria_nombre').')',
            $ubicacion,
            $lugar,
        ];
    }
}
