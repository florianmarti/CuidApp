<?php

namespace Tests\Feature\Rondines;

use App\Models\Contrato;
use App\Models\PuntoControl;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Arma el escenario típico: un predio con un punto, un guardia con su
 * expediente completo y un contrato vigente.
 */
trait ConEscenarioDeRondines
{
    protected function escenario(string $tipo = 'Nocturno'): array
    {
        $dueno = User::factory()->create();
        $zona = Zona::create(['name' => 'Bodega Iztacalco', 'user_id' => $dueno->id]);
        $guardia = User::factory()->vigiladorConExpediente()->create(['name' => 'Salvador Ramírez', 'sobrenombre' => 'Chava']);
        $contrato = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $guardia->id,
            'start_date' => now()->subDays(10),
            'end_date' => now()->addDays(20),
            'type' => $tipo,
            'status' => 'active',
        ]);
        $punto = $zona->puntosControl()->create([
            'nombre' => 'Portón norte',
            'latitud' => 19.3950000,
            'longitud' => -99.0970000,
            'radio_metros' => 25,
            'frecuencia_minutos' => 60,
            'activo' => true,
        ]);
        // El punto ya existía antes del periodo que se reporta.
        $punto->forceFill(['created_at' => now()->subDays(10)])->save();

        // Los rondines solo se aceptan con el turno abierto: el guardia ya
        // marcó su entrada.
        $turno = new \App\Models\Turno;
        $turno->forceFill([
            'zona_id' => $zona->id,
            'contrato_id' => $contrato->id,
            'vigilador_id' => $guardia->id,
            'inicio_en' => now()->subDays(10),
            'relevo_programado_en' => now()->addDays(30),
        ])->save();

        return compact('dueno', 'zona', 'guardia', 'contrato', 'punto', 'turno');
    }

    /** Crea un rondín directo en la base (para probar el reporte sin pasar por HTTP). */
    protected function rondinEn(array $e, string $horaLocal, bool $conArchivo = false): \App\Models\Rondin
    {
        $cuando = Carbon::parse($horaLocal, config('cuidapp.zona_horaria'))->utc();
        $ruta = 'rondines/prueba/'.uniqid().'.jpg';
        if ($conArchivo) {
            \Illuminate\Support\Facades\Storage::disk('local')->put($ruta, file_get_contents($this->fotoNueva()->getRealPath()));
            \Illuminate\Support\Facades\Storage::disk('local')->put($ruta.'.orig', 'ORIGINAL');
        }

        $rondin = new \App\Models\Rondin;
        $rondin->forceFill([
            'zona_id' => $e['zona']->id,
            'punto_control_id' => $e['punto']->id,
            'contrato_id' => $e['contrato']->id,
            'vigilador_id' => $e['guardia']->id,
            'latitud' => $e['punto']->latitud,
            'longitud' => $e['punto']->longitud,
            'precision_m' => 10,
            'distancia_m' => 3,
            'foto_original_path' => $ruta.'.orig',
            'foto_path' => $ruta,
            'foto_sha256' => hash('sha256', uniqid('', true)),
            'registrado_en' => $cuando,
        ])->save();

        return $rondin;
    }

    /** Una foto distinta cada vez (si fueran idénticas chocaría la regla de "foto repetida"). */
    protected function fotoNueva(): UploadedFile
    {
        $imagen = imagecreatetruecolor(800, 600);
        imagefill($imagen, 0, 0, imagecolorallocate($imagen, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        imagestring($imagen, 5, random_int(0, 700), random_int(0, 550), bin2hex(random_bytes(6)), imagecolorallocate($imagen, 255, 255, 255));
        $ruta = tempnam(sys_get_temp_dir(), 'foto').'.jpg';
        imagejpeg($imagen, $ruta, 80);
        imagedestroy($imagen);

        return new UploadedFile($ruta, 'foto.jpg', 'image/jpeg', null, true);
    }

    /** Coordenadas a unos $metros al norte del punto. */
    protected function aMetrosDe(PuntoControl $punto, float $metros): array
    {
        return ['latitud' => $punto->latitud + $metros / 111195, 'longitud' => $punto->longitud];
    }
}
