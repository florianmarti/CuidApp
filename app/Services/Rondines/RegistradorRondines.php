<?php

namespace App\Services\Rondines;

use App\Models\Contrato;
use App\Models\PuntoControl;
use App\Models\Rondin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra un rondín. Todas las reglas se revisan AQUÍ, en el servidor:
 * el navegador solo propone una ubicación y una foto.
 *
 * Orden de las revisiones (de la más barata a la más cara):
 * 1. precisión del GPS, 2. distancia al punto, 3. que no sea un doble envío,
 * 4. que la foto no se haya usado antes. Solo entonces se guardan archivos.
 */
class RegistradorRondines
{
    public function __construct(private FotoEvidencia $fotos) {}

    public function registrar(
        User $vigilador,
        Contrato $contrato,
        PuntoControl $punto,
        float $latitud,
        float $longitud,
        float $precision,
        UploadedFile $foto,
    ): Rondin {
        $precisionMax = (int) config('cuidapp.rondines.precision_max_m');
        if ($precision > $precisionMax) {
            throw ValidationException::withMessages([
                'precision' => 'Tu GPS tiene un error de ±'.(int) round($precision).' m (máximo '.$precisionMax.' m). Sal a cielo abierto y espera unos segundos.',
            ]);
        }

        $distancia = $punto->distanciaDesde($latitud, $longitud);
        if ($distancia > $punto->distanciaMaximaAceptada()) {
            throw ValidationException::withMessages([
                'distancia' => 'Estás a '.(int) round($distancia).' m de "'.$punto->nombre.'". Acércate a menos de '.$punto->radio_metros.' m.',
            ]);
        }

        $minutos = (int) config('cuidapp.rondines.minutos_entre_rondines');
        $reciente = Rondin::where('punto_control_id', $punto->id)
            ->where('vigilador_id', $vigilador->id)
            ->where('registrado_en', '>', now()->subMinutes($minutos))
            ->exists();
        if ($reciente) {
            throw ValidationException::withMessages([
                'punto' => 'Ya registraste este punto hace menos de '.$minutos.' minutos.',
            ]);
        }

        $huella = $this->fotos->huella($foto);
        if (Rondin::where('foto_sha256', $huella)->exists()) {
            throw ValidationException::withMessages(['foto' => 'Esta foto ya se usó en otro rondín. Toma una nueva.']);
        }

        $ahora = now();
        $lugar = $punto->zona->name.' · '.$punto->nombre;
        $rutas = $this->fotos->guardar(
            $foto,
            'rondines/zona-'.$punto->zona_id,
            LineasFranja::para($vigilador, $ahora, $latitud, $longitud, (int) round($precision), $lugar),
        );

        try {
            return DB::transaction(function () use ($vigilador, $contrato, $punto, $latitud, $longitud, $precision, $distancia, $rutas, $huella, $ahora) {
                $rondin = new Rondin;
                $rondin->forceFill([
                    'zona_id' => $punto->zona_id,
                    'punto_control_id' => $punto->id,
                    'contrato_id' => $contrato->id,
                    'vigilador_id' => $vigilador->id,
                    'latitud' => $latitud,
                    'longitud' => $longitud,
                    'precision_m' => (int) round($precision),
                    'distancia_m' => (int) round($distancia),
                    'foto_original_path' => $rutas['original'],
                    'foto_path' => $rutas['estampada'],
                    'foto_sha256' => $huella,
                    'registrado_en' => $ahora,
                ])->save();

                return $rondin;
            });
        } catch (\Throwable $e) {
            // Si la base falla (por ejemplo, dos envíos de la misma foto al
            // mismo tiempo chocan con el índice único), no dejamos archivos sueltos.
            $this->fotos->borrar($rutas);
            throw $e;
        }
    }
}
