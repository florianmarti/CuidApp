<?php

namespace App\Services\Turnos;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\PuntoControl;
use App\Models\Relevo;
use App\Models\Turno;
use App\Models\User;
use App\Models\Zona;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entrada, relevo cara a cara y cierre de turnos. Todas las reglas viven
 * aquí, en el servidor: el celular solo propone una ubicación.
 *
 * - Primera entrada: si nadie está en la zona, el guardia entra estando
 *   cerca de un punto activo del predio.
 * - Relevo: el entrante toca "Llegué para el relevo" cerca de un punto y el
 *   saliente toca "Entregar turno" (también cerca). Si el saliente no confirma
 *   en 15 minutos, el relevo se hace igual y se avisa al admin.
 * - El guardia nunca cierra su propio turno. Solo el relevo o el admin.
 */
class ControlDeTurnos
{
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
            $pendiente = Relevo::esperando()->where('turno_saliente_id', $abierto->id)->first();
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
                'estado' => 'esperando',
            ])->save();

            $minutos = (int) config('cuidapp.turnos.minutos_para_entregar');
            Notification::create([
                'user_id' => $abierto->vigilador_id,
                'contrato_id' => $abierto->contrato_id,
                'message' => "{$guardia->name} llegó para el relevo a las {$this->hora($ahora)}. Entra a Mi turno y toca Entregar turno.",
                'read' => false,
            ]);

            return [
                'tipo' => 'llegada',
                'mensaje' => "Llegada registrada a las {$this->hora($ahora)}. Pídele a {$abierto->vigilador->name} que toque Entregar turno. Si no lo hace en {$minutos} minutos, el cambio se hace solo.",
            ];
        });
    }

    /**
     * El saliente toca "Entregar turno", cerca de un punto, después de que
     * el entrante marcó su llegada.
     */
    public function entregarTurno(User $guardia, float $latitud, float $longitud, float $precision): string
    {
        $turno = Turno::abiertos()->where('vigilador_id', $guardia->id)->with('zona')->first();
        if (! $turno) {
            throw ValidationException::withMessages(['turno' => 'No tienes un turno abierto.']);
        }

        $relevo = Relevo::esperando()->where('turno_saliente_id', $turno->id)->with('entrante')->first();
        if (! $relevo) {
            throw ValidationException::withMessages(['turno' => 'Tu relevo todavía no marca su llegada. El turno se entrega cuando llegue.']);
        }

        $this->puntoCercano($turno->zona, $latitud, $longitud, $precision);

        $minutos = (int) config('cuidapp.turnos.minutos_para_entregar');
        $aTiempo = $relevo->llegada_en->gte(now()->subMinutes($minutos));

        $this->completar($relevo, $aTiempo, $aTiempo ? now() : $relevo->llegada_en, $aTiempo ? [$latitud, $longitud, $precision] : null);

        return "Turno entregado a {$relevo->entrante->name}. Ya puedes retirarte.";
    }

    /**
     * Cierra el turno del saliente y abre el del entrante. La hora del
     * relevo es la del segundo toque; si el saliente no confirmó, la de la
     * llegada del entrante.
     *
     * @param  array{0: float, 1: float, 2: float}|null  $entrega
     */
    public function completar(Relevo $relevo, bool $confirmado, CarbonInterface $realizado, ?array $entrega = null): void
    {
        DB::transaction(function () use ($relevo, $confirmado, $realizado, $entrega) {
            $relevo->refresh();
            if ($relevo->estado !== 'esperando') {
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

            $diferencia = (int) round($relevo->programado_en->diffInSeconds($realizado, false) / 60);

            $relevo->forceFill([
                'estado' => 'hecho',
                'turno_entrante_id' => $entrante->id,
                'confirmado_por_saliente' => $confirmado,
                'entrega_en' => $entrega ? $realizado : null,
                'entrega_latitud' => $entrega[0] ?? null,
                'entrega_longitud' => $entrega[1] ?? null,
                'entrega_precision_m' => isset($entrega[2]) ? (int) round($entrega[2]) : null,
                'realizado_en' => $realizado,
                'diferencia_min' => $diferencia,
            ])->save();

            $zona = $saliente->zona;
            $nombreEntrante = $entrante->vigilador?->name ?? 'El relevo';
            $nombreSaliente = $saliente->vigilador?->name ?? 'el guardia anterior';
            $texto = "Relevo en {$zona->name}: {$nombreEntrante} relevó a {$nombreSaliente} a las {$this->hora($realizado)} ({$relevo->diferenciaTexto()}).";
            if (! $confirmado) {
                $texto .= " {$nombreSaliente} no tocó Entregar turno: el cambio se hizo solo con la llegada de {$nombreEntrante}.";
            }
            $this->avisarAdminYDueno($zona, $texto, $relevo->contrato_entrante_id);

            Notification::create([
                'user_id' => $saliente->vigilador_id,
                'contrato_id' => $saliente->contrato_id,
                'message' => "Te relevó {$nombreEntrante} a las {$this->hora($realizado)}. Tu turno quedó cerrado.",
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
            Relevo::esperando()->where('turno_saliente_id', $turno->id)->update(['estado' => 'cancelado', 'updated_at' => now()]);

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
     * Lo que corre cada minuto: relevos sin confirmar y relevos que no llegan.
     *
     * @return array{relevos_sin_confirmar: int, avisos: int}
     */
    public function revisar(): array
    {
        $minutos = (int) config('cuidapp.turnos.minutos_para_entregar');
        $sinConfirmar = 0;

        Relevo::esperando()->where('llegada_en', '<=', now()->subMinutes($minutos))->get()
            ->each(function (Relevo $relevo) use (&$sinConfirmar) {
                $this->completar($relevo, false, $relevo->llegada_en);
                $sinConfirmar++;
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
                ->whereDoesntHave('relevoEsperando')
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

        return ['relevos_sin_confirmar' => $sinConfirmar, 'avisos' => $avisos];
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
