<?php

namespace Database\Seeders;

use App\Models\Contrato;
use App\Models\Incidente;
use App\Models\PuntoControl;
use App\Models\Rondin;
use App\Models\User;
use App\Models\Zona;
use App\Services\Rondines\EstampadorFotos;
use App\Services\Rondines\LineasFranja;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Datos de DEMOSTRACIÓN para enseñarle CuidApp a una empresa de seguridad.
 *
 * Uso (LOCAL o SERVIDOR):  php artisan db:seed --class=DemoRondinesSeeder
 *
 * - No lo llama DatabaseSeeder: solo corre si lo pides por nombre.
 * - El predio queda marcado como demo (es_demo) y su reporte dice
 *   "Datos de demostración", para que nadie lo confunda con rondines reales.
 * - Las contraseñas se generan al azar y se muestran UNA vez en la consola.
 * - No usa factories (Faker no se instala en producción con --no-dev).
 */
class DemoRondinesSeeder extends Seeder
{
    private const NOMBRE_PREDIO = 'Predio de demostración';

    public function run(EstampadorFotos $estampador): void
    {
        if (Zona::where('name', self::NOMBRE_PREDIO)->where('es_demo', true)->exists()) {
            $this->command?->warn('Ya existe el predio de demostración. No se creó nada.');

            return;
        }

        $tz = config('cuidapp.zona_horaria');
        $claves = ['admin' => Str::password(14, symbols: false), 'guardia' => Str::password(14, symbols: false)];
        $sufijo = Str::lower(Str::random(5));

        $admin = $this->usuario('Admin Demo', "admin-demo-{$sufijo}@cuidapp.test", $claves['admin'], 'admin');
        $guardia = $this->usuario('Juan Pérez', "guardia-demo-{$sufijo}@cuidapp.test", $claves['guardia'], 'vigilador', [
            'sobrenombre' => 'Juan P.',
            'phone_verified' => true,
            'contacto_emergencia_nombre' => 'Contacto de demostración',
            'contacto_emergencia_telefono' => '5500000000',
        ]);
        $dueno = $this->usuario('Dueño Demo', "dueno-demo-{$sufijo}@cuidapp.test", Str::password(20), 'user');

        foreach (User::DOCUMENTOS_EXPEDIENTE as $tipo) {
            $ruta = 'documents/demo/'.Str::slug($tipo).'-'.$sufijo.'.jpg';
            Storage::disk('local')->put($ruta, $this->imagen(600, 400, 'Documento de demostración: '.$tipo, [40, 40, 60]));
            $guardia->documents()->create(['file_path' => $ruta, 'type' => $tipo, 'verified' => true]);
        }

        $zona = Zona::create(['name' => self::NOMBRE_PREDIO, 'user_id' => $dueno->id]);
        $zona->forceFill(['es_demo' => true])->save();

        $inicio = CarbonImmutable::now($tz)->subDays(9)->startOfDay();
        $contrato = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $guardia->id,
            'start_date' => $inicio,
            'end_date' => $inicio->addDays(60),
            'type' => 'Nocturno',
            'status' => 'active',
        ]);

        // Cuatro puntos separados ~70 m entre sí (un terreno de ejemplo en CDMX).
        $base = [19.42360, -99.16270];
        $puntos = collect([
            ['Portón principal', 0, 0],
            ['Bodega', 0.00065, 0.00002],
            ['Barda poniente', 0.00062, -0.00068],
            ['Estacionamiento', -0.00002, -0.00070],
        ])->map(function ($p) use ($zona, $base, $inicio) {
            $punto = $zona->puntosControl()->create([
                'nombre' => $p[0],
                'latitud' => $base[0] + $p[1],
                'longitud' => $base[1] + $p[2],
                'radio_metros' => 25,
                'frecuencia_minutos' => 60,
                'activo' => true,
            ]);
            $punto->forceFill(['created_at' => $inicio])->save();

            return $punto;
        });

        // Una semana de turnos nocturnos (19:00 a 07:00). Para que el reporte
        // muestre cómo se ven los huecos, dos noches tienen un tramo sin rondín.
        $total = 0;
        $hoy = CarbonImmutable::now($tz);
        for ($n = 8; $n >= 1; $n--) {
            $noche = $hoy->subDays($n)->setTime(19, 0);
            foreach ($puntos as $i => $punto) {
                for ($t = $noche->addMinutes(10 + $i * 7); $t->lt($noche->addHours(12)); $t = $t->addMinutes(random_int(42, 57))) {
                    $hueco = ($n === 5 && $i === 2 && $t->hour >= 1 && $t->hour < 4)
                        || ($n === 2 && $t->hour >= 3 && $t->hour < 5);
                    if ($hueco || $t->isFuture()) {
                        continue;
                    }
                    $this->rondin($estampador, $zona, $contrato, $guardia, $punto, $t);
                    $total++;
                }
            }
        }

        $this->incidente($estampador, $zona, $contrato, $guardia, $puntos[1], $hoy->subDays(4)->setTime(2, 17),
            'persona_sospechosa', 'Dos personas revisando la barda por fuera. Se retiraron al prender la luz.');
        $this->incidente($estampador, $zona, $contrato, $guardia, $puntos[2], $hoy->subDays(2)->setTime(23, 41),
            'dano', 'Foco del poste poniente fundido; se reportó al encargado.');

        $this->command?->info("Predio de demostración creado: {$puntos->count()} puntos, {$total} rondines y 2 incidentes.");
        $this->command?->line('Guarda estas contraseñas ahora; no se vuelven a mostrar:');
        $this->command?->line("  Admin:   {$admin->email} / {$claves['admin']}");
        $this->command?->line("  Guardia: {$guardia->email} / {$claves['guardia']}");
    }

    private function usuario(string $nombre, string $email, string $clave, string $rol, array $extra = []): User
    {
        return User::forceCreate([
            'name' => $nombre,
            'email' => $email,
            'password' => Hash::make($clave),
            'email_verified_at' => now(),
            'is_confirmed' => true,
            'role' => $rol,
        ] + $extra);
    }

    private function rondin(EstampadorFotos $estampador, Zona $zona, Contrato $contrato, User $guardia, PuntoControl $punto, CarbonImmutable $cuando): void
    {
        // Pequeño desvío de GPS, como en la vida real.
        $lat = $punto->latitud + random_int(-8, 8) / 111195;
        $lng = $punto->longitud + random_int(-8, 8) / 104900;
        $precision = random_int(6, 22);
        $rutas = $this->fotos($estampador, 'rondines/zona-'.$zona->id, 'Foto de demostración · '.$punto->nombre,
            LineasFranja::para($guardia, $cuando, $lat, $lng, $precision, $zona->name.' · '.$punto->nombre), [20, 45, 60]);

        (new Rondin)->forceFill([
            'zona_id' => $zona->id,
            'punto_control_id' => $punto->id,
            'contrato_id' => $contrato->id,
            'vigilador_id' => $guardia->id,
            'latitud' => $lat,
            'longitud' => $lng,
            'precision_m' => $precision,
            'distancia_m' => (int) round($punto->distanciaDesde($lat, $lng)),
            'foto_original_path' => $rutas['original'],
            'foto_path' => $rutas['estampada'],
            'foto_sha256' => $rutas['sha256'],
            'registrado_en' => $cuando->utc(),
        ])->save();
    }

    private function incidente(EstampadorFotos $estampador, Zona $zona, Contrato $contrato, User $guardia, PuntoControl $punto, CarbonImmutable $cuando, string $tipo, string $nota): void
    {
        $rutas = $this->fotos($estampador, 'incidentes/zona-'.$zona->id, 'Foto de demostración · incidente',
            LineasFranja::para($guardia, $cuando, $punto->latitud, $punto->longitud, 12, $zona->name.' · Incidente: '.Incidente::TIPOS[$tipo]), [70, 25, 25]);

        (new Incidente)->forceFill([
            'zona_id' => $zona->id,
            'contrato_id' => $contrato->id,
            'vigilador_id' => $guardia->id,
            'tipo' => $tipo,
            'nota' => $nota,
            'latitud' => $punto->latitud,
            'longitud' => $punto->longitud,
            'precision_m' => 12,
            'foto_original_path' => $rutas['original'],
            'foto_path' => $rutas['estampada'],
            'foto_sha256' => $rutas['sha256'],
            'registrado_en' => $cuando->utc(),
        ])->save();
    }

    private function fotos(EstampadorFotos $estampador, string $carpeta, string $rotulo, array $lineas, array $color): array
    {
        $original = $this->imagen(960, 720, $rotulo, $color);
        $base = $carpeta.'/demo/'.Str::uuid();
        Storage::disk('local')->put($base.'-original.jpg', $original);
        Storage::disk('local')->put($base.'.jpg', $estampador->estampar($original, $lineas));

        return ['original' => $base.'-original.jpg', 'estampada' => $base.'.jpg', 'sha256' => hash('sha256', $original)];
    }

    /** Imagen de relleno con un rótulo, generada con GD (no hay fotos reales en la demo). */
    private function imagen(int $ancho, int $alto, string $rotulo, array $color): string
    {
        $img = imagecreatetruecolor($ancho, $alto);
        for ($y = 0; $y < $alto; $y++) {
            $f = $y / $alto;
            $c = imagecolorallocate($img, (int) ($color[0] * (1 - $f) + 10 * $f), (int) ($color[1] * (1 - $f) + 10 * $f), (int) ($color[2] * (1 - $f) + 15 * $f));
            imageline($img, 0, $y, $ancho, $y, $c);
        }
        $blanco = imagecolorallocate($img, 230, 230, 230);
        imagettftext($img, (int) ($ancho / 34), 0, (int) ($ancho * 0.06), (int) ($alto * 0.3), $blanco, config('cuidapp.rondines.fuente'), $rotulo);
        // Un detalle al azar para que cada imagen sea distinta (huella única).
        imagettftext($img, 10, 0, 12, 22, $blanco, config('cuidapp.rondines.fuente'), Str::random(12));

        ob_start();
        imagejpeg($img, null, 80);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
