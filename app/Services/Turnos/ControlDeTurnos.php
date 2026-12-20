<?php

namespace App\Services\Turnos;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\PuntoControl;
use App\Models\Relevo;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use App\Services\Rondines\FotoEvidencia;
use App\Services\Rondines\LineasFranja;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entrada, relevo cara a cara y cierre de turnos. Todas las reglas viven
 * aquí, en el servidor: el celular solo propone una ubicación.
 *
 * - Primera entrada: si nadie está en la zona, el guardia entra estando
 *   cerca de un punto activo del predio.
 * - Relevo: el que entra toca "Llegué para el relevo" cerca de un punto; el
 *   que sale entrega su reporte de novedades; el que entra lo acepta (cerca
 *   de un punto) y desde ese momento el predio es su responsabilidad.
 * - Si no acepta, o si recibe sin reporte, decide el admin. No hay cambio
 *   automático: mientras tanto el que sale sigue a cargo.
 * - El guardia nunca cierra su propio turno. Solo el relevo o el admin.
 */
class ControlDeTurnos
{
    public function __construct(private FotoEvidencia $fotos) {}

    /**
     * El guardia toca "Marcar entrada" o "Llegué para el relevo".
     *
     * @return array{tipo: string, mensaje: string}
     */
    public function marcarLlegada(User $guardia, Contrato $contrato, float $latitud, float $longitud, float $precision): array
    {
        $zona = $contrato->zona;
        [$punto] = $this->puntoCercano($zona, $latitud, $longitud, $precision);

        return DB::transaction(function () use ($guardia, $contrato, $zona, $punto, $latitud, $longitud, $precision) {
            $propio = Turno::abiertos()->where('vigilador_id', $guardia->id)->with('zona')->first();
            if ($propio) {
                throw ValidationException::withMessages([
                    'turno' => $propio->zona_id === $zona->id
                        ? 'Ya estás en la zona desde las '.$this->hora($propio->inicio_en).'.'
                        : 'Tienes un turno abierto en '.$propio->zona?->name.'. Primero entrégalo.',
                ]);
            }

            $abierto = Turno::abiertos()->where('zona_id', $zona->id)->with('vigilador')->lockForUpdate()->first();
            $ahora = now();

            // Nadie en la zona: primera entrada.
            if (! $abierto) {
                $turno = $this->abrirTurno($contrato, $ahora, $punto, $latitud, $longitud, $precision);
                $this->avisarAdminYDueno($zona, "{$guardia->name} marcó su entrada en {$zona->name} a las {$this->hora($ahora)}.", $contrato->id);

                return [
                    'tipo' => 'entrada',
                    'mensaje' => "Entrada registrada a las {$this->hora($ahora)}. Tu relevo es el {$this->fechaYHora($turno->relevo_programado_en)}.",
                ];
            }

            // Alguien está en la zona: esto es un relevo.
            $pendiente = Relevo::enCurso()->where('turno_saliente_id', $abierto->id)->first();
            if ($pendiente) {
                throw ValidationException::withMessages([
                    'turno' => $pendiente->entrante_id === $guardia->id
                        ? "Ya marcaste tu llegada a las {$this->hora($pendiente->llegada_en)}. Espera a que {$abierto->vigilador->name} toque Entregar turno."
                        : 'Otro guardia ya marcó su llegada para este relevo.',
                ]);
            }

            $relevo = new Relevo;
            $relevo->forceFill([
                'zona_id' => $zona->id,
                'turno_saliente_id' => $abierto->id,
                'contrato_entrante_id' => $contrato->id,
                'saliente_id' => $abierto->vigilador_id,
                'entrante_id' => $guardia->id,
                'programado_en' => $abierto->relevo_programado_en,
                'llegada_en' => $ahora,
                'llegada_punto_id' => $punto->id,
                'llegada_latitud' => $latitud,
                'llegada_longitud' => $longitud,
                'llegada_precision_m' => (int) round($precision),
                'estado' => 'esperando_reporte',
            ])->save();

            Notification::create([
                'user_id' => $abierto->vigilador_id,
                'contrato_id' => $abierto->contrato_id,
                'message' => "{$guardia->name} llegó para el relevo a las {$this->hora($ahora)}. Entra a Mi turno, llena tu reporte de entrega y toca Entregar turno.",
                'read' => false,
            ]);

            return [
                'tipo' => 'llegada',
                'mensaje' => "Llegada registrada a las {$this->hora($ahora)}. Espera el reporte de entrega de {$abierto->vigilador->name}; el turno pasa a ti cuando lo aceptes.",
            ];
        });
    }

    /**
     * El que sale entrega su reporte de novedades ("Entregar turno"), cerca
     * de un punto, después de que el que entra marcó su llegada. El turno
     * todavía no cambia: falta que el que entra lo acepte.
     *
     * @param  array{con_novedades: bool, texto: ?string, foto: ?UploadedFile}  $reporte
     */
    public function entregarTurno(User $guardia, float $latitud, float $longitud, float $precision, array $reporte): string
    {
        $turno = Turno::abiertos()->where('vigilador_id', $guardia->id)->with('zona')->first();
        if (! $turno) {
            throw ValidationException::withMessages(['turno' => 'No tienes un turno abierto.']);
        }

        $relevo = Relevo::where('turno_saliente_id', $turno->id)->where('estado', 'esperando_reporte')->with('entrante')->first();
        if (! $relevo) {
            $enCurso = Relevo::enCurso()->where('turno_saliente_id', $turno->id)->exists();
            throw ValidationException::withMessages(['turno' => $enCurso
                ? 'Ya entregaste tu reporte. Espera a que tu relevo lo acepte o a que decida el administrador.'
                : 'Tu relevo todavía no marca su llegada. El turno se entrega cuando llegue.']);
        }

        $this->puntoCercano($turno->zona, $latitud, $longitud, $precision);
        $this->guardarReporte($relevo, $guardia, $reporte);

        $relevo->forceFill([
            'estado' => 'esperando_aceptacion',
            'entrega_en' => now(),
            'entrega_latitud' => $latitud,
            'entrega_longitud' => $longitud,
            'entrega_precision_m' => (int) round($precision),
        ])->save();

        Notification::create([
            'user_id' => $relevo->entrante_id,
            'contrato_id' => $relevo->contrato_entrante_id,
            'message' => "{$guardia->name} entregó su reporte ({$this->textoNovedades($relevo)}). Revísalo en Mi turno y acepta o rechaza la entrega.",
            'read' => false,
        ]);

        return "Reporte entregado. Sigues a cargo hasta que {$relevo->entrante->name} acepte la entrega.";
    }

    /** El que entra acepta la entrega, cerca de un punto: el turno pasa a él. */
    public function aceptarEntrega(User $guardia, float $latitud, float $longitud, float $precision): string
    {
        $relevo = $this->relevoDelEntrante($guardia, ['esperando_aceptacion']);
        $this->puntoCercano($relevo->zona, $latitud, $longitud, $precision);

        $relevo->forceFill([
            'aceptado_en' => now(),
            'aceptacion_latitud' => $latitud,
            'aceptacion_longitud' => $longitud,
            'aceptacion_precision_m' => (int) round($precision),
        ])->save();

        $this->completar($relevo, now());

        return 'Aceptaste la entrega a las '.$this->hora(now()).'. Desde ahora el predio está a tu cargo.';
    }

    /** El que entra no acepta la entrega: el que sale sigue a cargo y decide el admin. */
    public function rechazarEntrega(User $guardia, string $motivo): string
    {
        $relevo = $this->relevoDelEntrante($guardia, ['esperando_aceptacion']);

        $relevo->forceFill([
            'estado' => 'rechazado',
            'rechazo_motivo' => $motivo,
            'rechazado_en' => now(),
        ])->save();

        $saliente = $relevo->saliente?->name ?? 'el guardia anterior';
        $this->avisarAdminYDueno($relevo->zona, "{$guardia->name} no aceptó la entrega de {$saliente} en {$relevo->zona->name}. Motivo: {$motivo}. {$saliente} sigue a cargo hasta que el administrador decida.", $relevo->contrato_entrante_id);
        Notification::create([
            'user_id' => $relevo->saliente_id,
            'contrato_id' => $relevo->turnoSaliente?->contrato_id,
            'message' => "{$guardia->name} no aceptó tu entrega. Motivo: {$motivo}. Sigues a cargo hasta que el administrador decida.",
            'read' => false,
        ]);

        return 'Rechazo enviado al administrador. '.$saliente.' sigue a cargo hasta que decida.';
    }

    /**
     * El que sale no entregó reporte a tiempo (por ejemplo, sin batería). El
     * que entra escribe su propio reporte y pide autorización al admin.
     *
     * @param  array{con_novedades: bool, texto: ?string, foto: ?UploadedFile}  $reporte
     */
    public function recibirSinReporte(User $guardia, float $latitud, float $longitud, float $precision, array $reporte): string
    {
        $relevo = $this->relevoDelEntrante($guardia, ['esperando_reporte']);

        $minutos = (int) config('cuidapp.turnos.minutos_sin_reporte');
        if ($relevo->llegada_en->gt(now()->subMinutes($minutos))) {
            throw ValidationException::withMessages(['turno' => "Espera al menos {$minutos} minutos desde tu llegada para recibir sin reporte."]);
        }

        $this->puntoCercano($relevo->zona, $latitud, $longitud, $precision);
        $this->guardarReporte($relevo, $guardia, $reporte);
        $relevo->forceFill([
            'estado' => 'pide_autorizacion',
            'aceptacion_latitud' => $latitud,
            'aceptacion_longitud' => $longitud,
            'aceptacion_precision_m' => (int) round($precision),
        ])->save();

        $saliente = $relevo->saliente?->name ?? 'el guardia anterior';
        $this->avisarAdminYDueno($relevo->zona, "{$guardia->name} pide recibir {$relevo->zona->name} sin reporte de {$saliente} ({$this->textoNovedades($relevo)}). Autoriza la entrega en Turnos ahora. Mientras tanto {$saliente} sigue a cargo.", $relevo->contrato_entrante_id);

        return 'Pediste autorización al administrador. El turno pasa a ti cuando la dé.';
    }

    /** El admin autoriza una entrega rechazada o sin reporte. */
    public function autorizarEntrega(Relevo $relevo, User $admin, string $nota): void
    {
        abort_unless(in_array($relevo->estado, ['rechazado', 'pide_autorizacion'], true), 422);

        $relevo->forceFill([
            'autorizado_por_id' => $admin->id,
            'autorizado_en' => now(),
            'nota_admin' => $nota,
        ])->save();

        $this->completar($relevo, now());

        foreach ([$relevo->entrante_id, $relevo->saliente_id] as $id) {
            Notification::create([
                'user_id' => $id,
                'contrato_id' => $relevo->contrato_entrante_id,
                'message' => "El administrador autorizó la entrega en {$relevo->zona->name}. Nota: {$nota}",
                'read' => false,
            ]);
        }
    }

    /** El admin pide al que sale un nuevo reporte (tras un rechazo). */
    public function pedirOtroReporte(Relevo $relevo, User $admin, ?string $nota): void
    {
        abort_unless($relevo->estado === 'rechazado', 422);

        $relevo->forceFill(['estado' => 'esperando_reporte', 'nota_admin' => $nota])->save();

        Notification::create([
            'user_id' => $relevo->saliente_id,
            'contrato_id' => $relevo->turnoSaliente?->contrato_id,
            'message' => 'El administrador pide un nuevo reporte de entrega en '.$relevo->zona->name.'.'.($nota ? " Nota: {$nota}" : '').' Corrígelo en Mi turno y vuelve a entregar.',
            'read' => false,
        ]);
    }

    /** El admin decide si un relevo fuera de horario cuenta en el balance. */
    public function contarEnBalance(Relevo $relevo, bool $cuenta): void
    {
        $relevo->forceFill(['cuenta_en_balance' => $cuenta])->save();
    }

    /**
     * Cierra el turno del que sale y abre el del que entra. La hora del
     * cambio es la aceptación (o la autorización del admin); el retraso se
     * mide desde la llegada.
     */
    public function completar(Relevo $relevo, CarbonInterface $realizado): void
    {
        DB::transaction(function () use ($relevo, $realizado) {
            $relevo->refresh();
            if (! in_array($relevo->estado, Relevo::EN_CURSO, true)) {
                return;
            }

            $saliente = Turno::with('vigilador', 'zona')->find($relevo->turno_saliente_id);
            if (! $saliente || ! $saliente->abierto()) {
                $relevo->forceFill(['estado' => 'cancelado'])->save();

                return;
            }

            $this->cerrarTurno($saliente, $realizado, 'relevo');

            $contratoEntrante = Contrato::findOrFail($relevo->contrato_entrante_id);
            $entrante = $this->abrirTurno(
                $contratoEntrante,
                $realizado,
                PuntoControl::find($relevo->llegada_punto_id),
                (float) $relevo->llegada_latitud,
                (float) $relevo->llegada_longitud,
                (float) $relevo->llegada_precision_m,
            );

            $diferencia = (int) round($relevo->programado_en->diffInSeconds($relevo->llegada_en, false) / 60);
            $fuera = $diferencia < -(int) config('cuidapp.turnos.minutos_fuera_de_horario');

            $relevo->forceFill([
                'estado' => 'hecho',
                'turno_entrante_id' => $entrante->id,
                'confirmado_por_saliente' => (int) $relevo->reporte_por_id === (int) $relevo->saliente_id,
                'realizado_en' => $realizado,
                'diferencia_min' => $diferencia,
                'fuera_de_horario' => $fuera,
                'cuenta_en_balance' => ! $fuera,
            ])->save();

            $zona = $saliente->zona;
            $nombreEntrante = $entrante->vigilador?->name ?? 'El relevo';
            $nombreSaliente = $saliente->vigilador?->name ?? 'el guardia anterior';
            $como = $relevo->autorizado_por_id ? 'con autorización del administrador' : 'aceptó la entrega';
            $texto = "Relevo en {$zona->name}: {$nombreEntrante} recibió de {$nombreSaliente} a las {$this->hora($realizado)} ({$como}; llegó {$relevo->diferenciaTexto()}; {$this->textoNovedades($relevo)}).";
            if ($fuera) {
                $texto .= ' Quedó fuera de horario y no cuenta en el balance.';
            }
            $this->avisarAdminYDueno($zona, $texto, $relevo->contrato_entrante_id);

            Notification::create([
                'user_id' => $saliente->vigilador_id,
                'contrato_id' => $saliente->contrato_id,
                'message' => "{$nombreEntrante} recibió el turno a las {$this->hora($realizado)}. Tu turno quedó cerrado.",
                'read' => false,
            ]);
        });
    }

    /** El admin cierra un turno a mano, con un motivo (corregir un error, una baja…). */
    public function cerrarPorAdmin(Turno $turno, User $admin, string $nota): void
    {
        DB::transaction(function () use ($turno, $admin, $nota) {
            $turno->refresh();
            if (! $turno->abierto()) {
                return;
            }

            $this->cerrarTurno($turno, now(), 'admin', $nota, $admin);
            Relevo::enCurso()->where('turno_saliente_id', $turno->id)->update(['estado' => 'cancelado', 'updated_at' => now()]);

            Notification::create([
                'user_id' => $turno->vigilador_id,
                'contrato_id' => $turno->contrato_id,
                'message' => "El administrador cerró tu turno en {$turno->zona?->name} a las {$this->hora(now())}. Motivo: {$nota}",
                'read' => false,
            ]);
            if ($turno->zona?->user_id) {
                Notification::create([
                    'user_id' => $turno->zona->user_id,
                    'contrato_id' => $turno->contrato_id,
                    'message' => "El turno de {$turno->vigilador?->name} en {$turno->zona->name} se cerró a las {$this->hora(now())}.",
                    'read' => false,
                ]);
            }
        });
    }

    /** Cierra los turnos abiertos de un guardia que el admin suspende o da de baja. */
    public function cerrarTurnosDe(User $guardia, User $admin, string $nota): void
    {
        Turno::abiertos()->where('vigilador_id', $guardia->id)->with('zona', 'vigilador')->get()
            ->each(fn (Turno $t) => $this->cerrarPorAdmin($t, $admin, $nota));
    }

    /**
     * Lo que corre cada minuto: avisa cuando el relevo llegó y no hay
     * reporte, y cuando el relevo no llega. No cambia turnos por su cuenta.
     *
     * @return array{sin_reporte: int, avisos: int}
     */
    public function revisar(): array
    {
        $minutos = (int) config('cuidapp.turnos.minutos_sin_reporte');
        $sinReporte = 0;

        Relevo::where('estado', 'esperando_reporte')
            ->whereNull('aviso_sin_reporte_en')
            ->where('llegada_en', '<=', now()->subMinutes($minutos))
            ->with('zona', 'saliente', 'entrante')
            ->get()
            ->each(function (Relevo $relevo) use (&$sinReporte) {
                $this->avisarAdminYDueno(
                    $relevo->zona,
                    "{$relevo->entrante?->name} llegó a {$relevo->zona->name} a las {$this->hora($relevo->llegada_en)} y {$relevo->saliente?->name} no ha entregado su reporte. {$relevo->saliente?->name} sigue a cargo.",
                    $relevo->contrato_entrante_id,
                );
                Notification::create([
                    'user_id' => $relevo->entrante_id,
                    'contrato_id' => $relevo->contrato_entrante_id,
                    'message' => 'Si '.$relevo->saliente?->name.' no puede entregar, en Mi turno puedes recibir sin su reporte y pedir autorización al administrador.',
                    'read' => false,
                ]);
                $relevo->forceFill(['aviso_sin_reporte_en' => now()])->save();
                $sinReporte++;
            });

        $avisos = 0;
        $umbrales = [
            'aviso_retraso_15_en' => (int) config('cuidapp.turnos.aviso_retraso_1_min'),
            'aviso_retraso_2h_en' => (int) config('cuidapp.turnos.aviso_retraso_2_min'),
        ];

        foreach ($umbrales as $columna => $min) {
            Turno::abiertos()
                ->whereNull($columna)
                ->where('relevo_programado_en', '<=', now()->subMinutes($min))
                ->whereDoesntHave('relevoEnCurso')
                ->with('zona', 'vigilador')
                ->get()
                ->each(function (Turno $turno) use ($columna, &$avisos) {
                    $zona = $turno->zona;
                    $hayRelevo = Contrato::vigente()->where('zona_id', $zona->id)
                        ->where('vigilador_id', '!=', $turno->vigilador_id)->exists();
                    $retraso = $turno->minutosDeRetraso();

                    $texto = $hayRelevo
                        ? "El relevo de {$zona->name} no ha llegado (tocaba a las {$this->hora($turno->relevo_programado_en)}, {$retraso} min de retraso). {$turno->vigilador?->name} sigue en la zona."
                        : "{$zona->name} no tiene guardia de relevo asignado (el cambio tocaba a las {$this->hora($turno->relevo_programado_en)}). {$turno->vigilador?->name} sigue en la zona.";

                    $this->avisarAdminYDueno($zona, $texto, $turno->contrato_id);
                    $turno->forceFill([$columna => now()])->save();
                    $avisos++;
                });
        }

        return ['sin_reporte' => $sinReporte, 'avisos' => $avisos];
    }

    /**
     * Cuándo toca el siguiente relevo de un turno que empieza en $inicio:
     * la primera hora de relevo del predio que cae después de la mitad del
     * turno. Así, entrar 10 minutos antes de las 07:00 no adelanta el relevo
     * a esas 07:00, sino al día siguiente.
     */
    public function relevoProgramado(Zona $zona, int $horasPorTurno, CarbonInterface $inicio): CarbonImmutable
    {
        $tz = config('cuidapp.zona_horaria');
        $desde = CarbonImmutable::parse($inicio)->setTimezone($tz)->addMinutes($horasPorTurno * 30);
        [$h, $m] = array_map('intval', explode(':', $zona->horaRelevo()));

        $slot = $desde->subDay()->setTime($h, $m);
        while ($slot->lte($desde)) {
            $slot = $slot->addHours($horasPorTurno);
        }

        return $slot->utc();
    }

    /**
     * Balance de un mes por guardia: minutos que llegó tarde y minutos a su
     * favor (cubiertos de más) o en contra.
     *
     * @return Collection<int, array{guardia: ?User, relevos: int, minutos_tarde: int, balance: int}>
     */
    public function balanceDelMes(CarbonImmutable $mes): Collection
    {
        $tz = config('cuidapp.zona_horaria');
        $inicio = $mes->setTimezone($tz)->startOfMonth();
        $fin = $inicio->endOfMonth();

        $relevos = Relevo::hechos()
            ->where('cuenta_en_balance', true)
            ->whereBetween('realizado_en', [$inicio->utc(), $fin->utc()])
            ->get();

        $filas = [];
        foreach ($relevos as $r) {
            $d = (int) $r->diferencia_min;
            foreach ([[$r->saliente_id, $d, false], [$r->entrante_id, -$d, true]] as [$id, $aFavor, $esEntrante]) {
                $filas[$id] ??= ['relevos' => 0, 'minutos_tarde' => 0, 'balance' => 0];
                $filas[$id]['relevos']++;
                $filas[$id]['balance'] += $aFavor;
                if ($esEntrante && $d > 0) {
                    $filas[$id]['minutos_tarde'] += $d;
                }
            }
        }

        $usuarios = User::whereIn('id', array_keys($filas))->get()->keyBy('id');

        return collect($filas)
            ->map(fn ($f, $id) => ['guardia' => $usuarios[$id] ?? null] + $f)
            ->sortBy(fn ($f) => $f['guardia']?->name)
            ->values();
    }

    /**
     * El punto activo más cercano del predio, si el guardia está dentro de su
     * radio (más el margen del GPS) y con buena precisión.
     *
     * @return array{0: PuntoControl, 1: float}
     */
    public function puntoCercano(Zona $zona, float $latitud, float $longitud, float $precision): array
    {
        $precisionMax = (int) config('cuidapp.rondines.precision_max_m');
        if ($precision > $precisionMax) {
            throw ValidationException::withMessages([
                'precision' => 'Tu GPS tiene un error de ±'.(int) round($precision).' m (máximo '.$precisionMax.' m). Sal a cielo abierto y espera unos segundos.',
            ]);
        }

        $puntos = $zona->puntosControl()->where('activo', true)->get();
        if ($puntos->isEmpty()) {
            throw ValidationException::withMessages([
                'ubicacion' => 'Este predio todavía no tiene puntos de control. Pídele al administrador que agregue uno.',
            ]);
        }

        $cercano = $puntos
            ->map(fn (PuntoControl $p) => [$p, $p->distanciaDesde($latitud, $longitud)])
            ->sortBy(fn ($par) => $par[1])
            ->first();

        [$punto, $distancia] = $cercano;
        if ($distancia > $punto->distanciaMaximaAceptada()) {
            throw ValidationException::withMessages([
                'distancia' => 'Estás a '.(int) round($distancia).' m de "'.$punto->nombre.'", el punto más cercano. Acércate a menos de '.$punto->radio_metros.' m.',
            ]);
        }

        return [$punto, $distancia];
    }

    /** El relevo en curso en el que este guardia es el que entra, en uno de esos estados. */
    private function relevoDelEntrante(User $guardia, array $estados): Relevo
    {
        $relevo = Relevo::where('entrante_id', $guardia->id)->whereIn('estado', $estados)
            ->with('zona', 'saliente', 'turnoSaliente')->latest('id')->first();

        if (! $relevo) {
            throw ValidationException::withMessages(['turno' => 'No tienes una entrega pendiente.']);
        }

        return $relevo;
    }

    /** @param  array{con_novedades: bool, texto: ?string, foto: ?UploadedFile}  $reporte */
    private function guardarReporte(Relevo $relevo, User $autor, array $reporte): void
    {
        $texto = trim((string) ($reporte['texto'] ?? ''));
        if ($reporte['con_novedades'] && mb_strlen($texto) < 3) {
            throw ValidationException::withMessages(['texto' => 'Escribe cuáles son las novedades.']);
        }

        $rutas = null;
        if ($reporte['foto'] ?? null) {
            $lugar = $relevo->zona->name.' · Reporte de entrega';
            $rutas = $this->fotos->guardar(
                $reporte['foto'],
                'relevos/zona-'.$relevo->zona_id,
                LineasFranja::para($autor, now(), null, null, null, $lugar),
            );
        }

        // Un reporte nuevo (por ejemplo, tras un rechazo) reemplaza al anterior, foto incluida.
        if ($relevo->reporte_foto_path) {
            $this->fotos->borrar(array_filter([$relevo->reporte_foto_path, $relevo->reporte_foto_original_path]));
        }

        $relevo->forceFill([
            'reporte_con_novedades' => (bool) $reporte['con_novedades'],
            'reporte_texto' => $texto !== '' ? $texto : null,
            'reporte_foto_path' => $rutas['estampada'] ?? null,
            'reporte_foto_original_path' => $rutas['original'] ?? null,
            'reporte_por_id' => $autor->id,
            'reporte_en' => now(),
        ]);
    }

    private function textoNovedades(Relevo $relevo): string
    {
        return $relevo->reporte_con_novedades ? 'con novedades' : 'sin novedades';
    }

    private function abrirTurno(Contrato $contrato, CarbonInterface $inicio, ?PuntoControl $punto, float $latitud, float $longitud, float $precision): Turno
    {
        $turno = new Turno;
        $turno->forceFill([
            'zona_id' => $contrato->zona_id,
            'contrato_id' => $contrato->id,
            'vigilador_id' => $contrato->vigilador_id,
            'inicio_en' => $inicio,
            'relevo_programado_en' => $this->relevoProgramado($contrato->zona, $contrato->horasPorTurno(), $inicio),
            'entrada_punto_id' => $punto?->id,
            'entrada_latitud' => $latitud,
            'entrada_longitud' => $longitud,
            'entrada_precision_m' => (int) round($precision),
        ])->save();

        $contrato->forceFill(['is_working' => true])->save();

        return $turno->load('vigilador');
    }

    private function cerrarTurno(Turno $turno, CarbonInterface $fin, string $motivo, ?string $nota = null, ?User $admin = null): void
    {
        $turno->forceFill([
            'fin_en' => $fin,
            'motivo_fin' => $motivo,
            'nota_cierre' => $nota,
            'cerrado_por_id' => $admin?->id,
        ])->save();

        Contrato::whereKey($turno->contrato_id)->update(['is_working' => false]);
    }

    private function avisarAdminYDueno(Zona $zona, string $texto, ?int $contratoId): void
    {
        Notification::notifyAdmins($texto, ['contrato_id' => $contratoId]);
        if ($zona->user_id) {
            Notification::create([
                'user_id' => $zona->user_id,
                'contrato_id' => $contratoId,
                'message' => $texto,
                'read' => false,
            ]);
        }
    }

    private function hora(CarbonInterface $momento): string
    {
        return CarbonImmutable::parse($momento)->setTimezone(config('cuidapp.zona_horaria'))->format('H:i');
    }

    private function fechaYHora(CarbonInterface $momento): string
    {
        $local = CarbonImmutable::parse($momento)->setTimezone(config('cuidapp.zona_horaria'));

        return $local->format('d/m').' a las '.$local->format('H:i');
    }
}
