<?php

namespace Database\Seeders;

use App\Models\Contrato;
use App\Models\Incidente;
use App\Models\PuntoControl;
use App\Models\Relevo;
use App\Models\Rondin;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use App\Services\Rondines\EstampadorFotos;
use App\Services\Rondines\LineasFranja;
use App\Services\Turnos\ControlDeTurnos;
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
        $claves = [
            'admin' => Str::password(14, symbols: false),
            'guardia' => Str::password(14, symbols: false),
            'relevo' => Str::password(14, symbols: false),
        ];
        $sufijo = Str::lower(Str::random(5));

        $admin = $this->usuario('Admin Demo', "admin-demo-{$sufijo}@cuidapp.test", $claves['admin'], 'admin');
        $juan = $this->guardiaDemo('Juan Pérez', 'Juan P.', "guardia-demo-{$sufijo}@cuidapp.test", $claves['guardia']);
        $pedro = $this->guardiaDemo('Pedro López', 'Pedro L.', "relevo-demo-{$sufijo}@cuidapp.test", $claves['relevo']);
        $dueno = $this->usuario('Dueño Demo', "dueno-demo-{$sufijo}@cuidapp.test", Str::password(20), 'user');

        $zona = Zona::create(['name' => self::NOMBRE_PREDIO, 'user_id' => $dueno->id]);
        $zona->forceFill(['es_demo' => true, 'hora_relevo' => '07:00'])->save();

        $inicio = CarbonImmutable::now($tz)->subDays(9)->startOfDay();
        $contratos = collect([$juan, $pedro])->map(fn (User $g) => Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $g->id,
            'start_date' => $inicio,
            'end_date' => $inicio->addDays(60),
            'type' => '24x24',
            'status' => 'active',
        ]));

        // Cuatro puntos separados ~70 m entre sí (un terreno de ejemplo en CDMX).
        $base = [19.42360, -99.16270];
        foreach ([
            ['Portón principal', 0, 0],
            ['Bodega', 0.00065, 0.00002],
            ['Barda poniente', 0.00062, -0.00068],
            ['Estacionamiento', -0.00002, -0.00070],
        ] as $p) {
            $punto = $zona->puntosControl()->create([
                'nombre' => $p[0],
                'latitud' => $base[0] + $p[1],
                'longitud' => $base[1] + $p[2],
                'radio_metros' => 25,
                'frecuencia_minutos' => 60,
                'activo' => true,
            ]);
            $punto->forceFill(['created_at' => $inicio])->save();
        }

        $r = $this->historial($estampador, $zona, [$juan, $pedro], $contratos->all());

        $this->command?->info("Predio de demostración creado: 4 puntos, 2 guardias 24x24, {$r['rondines']} rondines, {$r['relevos']} relevos y 2 incidentes.");
        $this->command?->line('Guarda estas contraseñas ahora; no se vuelven a mostrar:');
        $this->command?->line("  Admin:          {$admin->email} / {$claves['admin']}");
        $this->command?->line("  Guardia:        {$juan->email} / {$claves['guardia']}");
        $this->command?->line("  Guardia relevo: {$pedro->email} / {$claves['relevo']}");
    }

    /**
     * Para un predio de demostración que ya existe (creado antes de los
     * turnos 24x24): agrega a Pedro López como guardia de relevo, pasa los
     * dos contratos a 24x24 y rehace el historial del predio demo con turnos
     * alternados, relevos y rondines. Solo toca el predio marcado como demo.
     */
    public function agregarRelevo(EstampadorFotos $estampador): void
    {
        $zona = Zona::where('name', self::NOMBRE_PREDIO)->where('es_demo', true)->first();
        if (! $zona) {
            $this->command?->warn('No existe el predio de demostración. Corre primero DemoRondinesSeeder.');

            return;
        }

        $contratoJuan = Contrato::where('zona_id', $zona->id)->where('status', 'active')->with('vigilador')->orderBy('id')->first();
        if (! $contratoJuan) {
            $this->command?->warn('El predio de demostración no tiene un contrato activo. No se cambió nada.');

            return;
        }
        if (Contrato::where('zona_id', $zona->id)->where('status', 'active')->count() >= 2) {
            $this->command?->warn('El predio de demostración ya tiene guardia de relevo. No se cambió nada.');

            return;
        }

        $clave = Str::password(14, symbols: false);
        $email = 'relevo-demo-'.Str::lower(Str::random(5)).'@cuidapp.test';
        $pedro = $this->guardiaDemo('Pedro López', 'Pedro L.', $email, $clave);

        $contratoJuan->update(['type' => '24x24']);
        $contratoPedro = Contrato::create([
            'zona_id' => $zona->id,
            'vigilador_id' => $pedro->id,
            'start_date' => $contratoJuan->start_date,
            'end_date' => $contratoJuan->end_date,
            'type' => '24x24',
            'status' => 'active',
        ]);
        $zona->forceFill(['hora_relevo' => '07:00'])->save();

        // Borra el historial viejo del predio demo (y sus fotos) para rehacerlo
        // con los dos guardias.
        foreach ([Rondin::where('zona_id', $zona->id)->get(), Incidente::where('zona_id', $zona->id)->get()] as $filas) {
            foreach ($filas as $fila) {
                Storage::disk('local')->delete([$fila->foto_path, $fila->foto_original_path]);
                $fila->delete();
            }
        }
        Relevo::where('zona_id', $zona->id)->delete();
        Turno::where('zona_id', $zona->id)->delete();

        $r = $this->historial($estampador, $zona, [$contratoJuan->vigilador, $pedro], [$contratoJuan, $contratoPedro]);

        $this->command?->info("Listo: {$pedro->name} es el guardia de relevo del predio demo. {$r['rondines']} rondines y {$r['relevos']} relevos de ejemplo.");
        $this->command?->line('Guarda esta contraseña ahora; no se vuelve a mostrar:');
        $this->command?->line("  Guardia relevo: {$pedro->email} / {$clave}");
    }

    /**
     * Una semana de turnos 24x24 alternados, con relevo a las 07:00 (a veces
     * tarde, a veces antes), rondines de cada guardia en su turno y dos
     * incidentes. El turno de hoy queda abierto. Para que el reporte muestre
     * cómo se ven los huecos, dos turnos tienen un tramo sin rondín.
     *
     * @param  array{0: User, 1: User}  $guardias
     * @param  array{0: Contrato, 1: Contrato}  $contratos
     * @return array{rondines: int, relevos: int}
     */
    private function historial(EstampadorFotos $estampador, Zona $zona, array $guardias, array $contratos): array
    {
        $tz = config('cuidapp.zona_horaria');
        $ahora = CarbonImmutable::now($tz);
        $puntos = $zona->puntosControl()->get();
        $control = app(ControlDeTurnos::class);
        $admin = User::where('role', 'admin')->orderBy('id')->first();

        // Minutos de diferencia de cada relevo (positivo = el que entra llegó tarde).
        $diferencias = [0, 12, -5, 3, 0, 25, -2, 8, 0];

        // Turnos que empiezan a las 07:00 de hace 8 días, hasta hoy.
        $inicios = [];
        for ($d = 8; $d >= 0; $d--) {
            $programado = $ahora->subDays($d)->setTime(7, 0);
            $real = $programado->addMinutes($d === 8 ? 0 : $diferencias[$d]);
            if ($real->gt($ahora)) {
                break;
            }
            $inicios[] = [$programado, $real];
        }

        $rondines = 0;
        $relevos = 0;
        $turnoAnterior = null;
        foreach ($inicios as $k => [$programado, $real]) {
            $g = $k % 2;
            $guardia = $guardias[$g];
            $contrato = $contratos[$g];
            $fin = $inicios[$k + 1][1] ?? null;
            $punto = $puntos->first();

            $turno = new Turno;
            $turno->forceFill([
                'zona_id' => $zona->id,
                'contrato_id' => $contrato->id,
                'vigilador_id' => $guardia->id,
                'inicio_en' => $real->utc(),
                'relevo_programado_en' => $control->relevoProgramado($zona, 24, $real),
                'fin_en' => $fin?->utc(),
                'motivo_fin' => $fin ? 'relevo' : null,
                'entrada_punto_id' => $punto->id,
                'entrada_latitud' => $punto->latitud,
                'entrada_longitud' => $punto->longitud,
                'entrada_precision_m' => 10,
            ])->save();

            if ($turnoAnterior) {
                // Llega unos minutos antes de recibir: lee el reporte y acepta.
                $llegada = $real->subMinutes(6);
                $sinReporte = $k === 5; // el que salía se quedó sin batería: autorizó el admin
                $novedades = [3 => 'Foco del poste poniente fundido.', 7 => 'Portón de la bodega forzado; ya se aseguró con cadena.'][$k] ?? null;
                (new Relevo)->forceFill([
                    'zona_id' => $zona->id,
                    'turno_saliente_id' => $turnoAnterior->id,
                    'turno_entrante_id' => $turno->id,
                    'contrato_entrante_id' => $contrato->id,
                    'saliente_id' => $turnoAnterior->vigilador_id,
                    'entrante_id' => $guardia->id,
                    'programado_en' => $programado->utc(),
                    'llegada_en' => $llegada->utc(),
                    'llegada_punto_id' => $punto->id,
                    'llegada_latitud' => $punto->latitud,
                    'llegada_longitud' => $punto->longitud,
                    'llegada_precision_m' => 10,
                    'entrega_en' => $sinReporte ? null : $real->subMinutes(3)->utc(),
                    'entrega_latitud' => $sinReporte ? null : $punto->latitud,
                    'entrega_longitud' => $sinReporte ? null : $punto->longitud,
                    'entrega_precision_m' => $sinReporte ? null : 12,
                    'reporte_con_novedades' => $novedades !== null,
                    'reporte_texto' => $sinReporte ? 'El guardia saliente no pudo entregar (sin batería). Predio sin novedades a la vista.' : $novedades,
                    'reporte_por_id' => $sinReporte ? $guardia->id : $turnoAnterior->vigilador_id,
                    'reporte_en' => $real->subMinutes(3)->utc(),
                    'aceptado_en' => $sinReporte ? null : $real->utc(),
                    'autorizado_por_id' => $sinReporte ? $admin?->id : null,
                    'autorizado_en' => $sinReporte ? $real->utc() : null,
                    'nota_admin' => $sinReporte ? 'Confirmado por teléfono con el guardia saliente.' : null,
                    'estado' => 'hecho',
                    'confirmado_por_saliente' => ! $sinReporte,
                    'realizado_en' => $real->utc(),
                    'diferencia_min' => (int) $programado->diffInMinutes($llegada, false),
                ])->save();
                $relevos++;
            }

            // Rondines del turno en cada punto, cada 42 a 57 minutos.
            $hasta = ($fin ?? $ahora)->min($ahora);
            foreach ($puntos as $i => $p) {
                for ($t = $real->addMinutes(10 + $i * 7); $t->lt($hasta); $t = $t->addMinutes(random_int(42, 57))) {
                    $hueco = ($k === 3 && $i === 2 && $t->hour >= 1 && $t->hour < 4)
                        || ($k === 6 && $t->hour >= 3 && $t->hour < 5);
                    if ($hueco) {
                        continue;
                    }
                    $this->rondin($estampador, $zona, $contrato, $guardia, $p, $t);
                    $rondines++;
                }
            }

            $turnoAnterior = $turno;
        }

        Contrato::whereIn('id', collect($contratos)->pluck('id'))->update(['is_working' => false]);
        if ($turnoAnterior && $turnoAnterior->fin_en === null) {
            Contrato::whereKey($turnoAnterior->contrato_id)->update(['is_working' => true]);
        }

        // Dos incidentes, del guardia que estaba de turno a esa hora.
        foreach ([
            [$ahora->subDays(4)->setTime(2, 17), 1, 'persona_sospechosa', 'Dos personas revisando la barda por fuera. Se retiraron al prender la luz.'],
            [$ahora->subDays(2)->setTime(23, 41), 2, 'dano', 'Foco del poste poniente fundido; se reportó al encargado.'],
        ] as [$cuando, $ip, $tipo, $nota]) {
            $turno = Turno::where('zona_id', $zona->id)->where('inicio_en', '<=', $cuando->utc())
                ->orderByDesc('inicio_en')->first();
            $g = $turno && $turno->vigilador_id === $guardias[1]->id ? 1 : 0;
            $this->incidente($estampador, $zona, $contratos[$g], $guardias[$g], $puntos->get($ip) ?? $puntos->first(), $cuando, $tipo, $nota);
        }

        return ['rondines' => $rondines, 'relevos' => $relevos];
    }

    private function guardiaDemo(string $nombre, string $sobrenombre, string $email, string $clave): User
    {
        $guardia = $this->usuario($nombre, $email, $clave, 'vigilador', [
            'sobrenombre' => $sobrenombre,
            'phone_verified' => true,
            'contacto_emergencia_nombre' => 'Contacto de demostración',
            'contacto_emergencia_telefono' => '5500000000',
        ]);

        foreach (User::DOCUMENTOS_EXPEDIENTE as $tipo) {
            $ruta = 'documents/demo/'.Str::slug($tipo).'-'.Str::lower(Str::random(6)).'.jpg';
            Storage::disk('local')->put($ruta, $this->imagen(600, 400, 'Documento de demostración: '.$tipo, [40, 40, 60]));
            $guardia->documents()->create(['file_path' => $ruta, 'type' => $tipo, 'verified' => true]);
        }

        return $guardia;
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
