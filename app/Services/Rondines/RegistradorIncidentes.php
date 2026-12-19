<?php

namespace App\Services\Rondines;

use App\Models\Contrato;
use App\Models\Incidente;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra un incidente y avisa a los admins.
 *
 * A diferencia del rondín, aquí no se rechaza por GPS impreciso o lejano:
 * lo importante es que el reporte llegue. La ubicación se guarda tal cual.
 */
class RegistradorIncidentes
{
    public function __construct(private FotoEvidencia $fotos) {}

    public function registrar(
        User $vigilador,
        Contrato $contrato,
        string $tipo,
        ?string $nota,
        ?float $latitud,
        ?float $longitud,
        ?float $precision,
        UploadedFile $foto,
    ): Incidente {
        $huella = $this->fotos->huella($foto);
        if (Incidente::where('foto_sha256', $huella)->exists()) {
            throw ValidationException::withMessages(['foto' => 'Esta foto ya se usó en otro incidente. Toma una nueva.']);
        }

        $zona = $contrato->zona;
        $ahora = now();
        $precisionRedondeada = $precision !== null ? (int) round($precision) : null;
        $lugar = $zona->name.' · Incidente: '.(Incidente::TIPOS[$tipo] ?? $tipo);
        $rutas = $this->fotos->guardar(
            $foto,
            'incidentes/zona-'.$zona->id,
            LineasFranja::para($vigilador, $ahora, $latitud, $longitud, $precisionRedondeada, $lugar),
        );

        try {
            $incidente = DB::transaction(function () use ($vigilador, $contrato, $tipo, $nota, $latitud, $longitud, $precisionRedondeada, $rutas, $huella, $ahora) {
                $incidente = new Incidente;
                $incidente->forceFill([
                    'zona_id' => $contrato->zona_id,
                    'contrato_id' => $contrato->id,
                    'vigilador_id' => $vigilador->id,
                    'tipo' => $tipo,
                    'nota' => $nota,
                    'latitud' => $latitud,
                    'longitud' => $longitud,
                    'precision_m' => $precisionRedondeada,
                    'foto_original_path' => $rutas['original'],
                    'foto_path' => $rutas['estampada'],
                    'foto_sha256' => $huella,
                    'registrado_en' => $ahora,
                ])->save();

                return $incidente;
            });
        } catch (\Throwable $e) {
            $this->fotos->borrar($rutas);
            throw $e;
        }

        $hora = $ahora->copy()->setTimezone(config('cuidapp.zona_horaria'))->format('H:i');
        Notification::notifyAdmins(
            "Incidente en {$zona->name} a las {$hora}: {$incidente->tipoLegible()}, reportado por {$vigilador->nombreParaFoto()}.",
            ['data' => ['incidente_id' => $incidente->id, 'zona_id' => $zona->id]],
        );

        return $incidente;
    }
}
