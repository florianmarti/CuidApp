<?php

namespace App\Services\Rondines;

use App\Models\Contrato;
use App\Models\PuntoControl;
use App\Models\Zona;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Arma el reporte de un predio para un periodo: rondines, huecos e incidentes.
 *
 * Idea clave: un "hueco" solo cuenta dentro del horario en que hubo guardia.
 * Si el contrato es nocturno (19:00 a 07:00), las horas del día no son huecos:
 * nadie tenía que pasar. Por eso primero calculamos las "ventanas de
 * cobertura" a partir de los contratos, y después medimos dentro de ellas.
 *
 * Todo lo que se cuenta sale de rondines reales; el reporte nunca rellena.
 */
class GeneradorReporte
{
    /**
     * @param  string  $desde  fecha local Y-m-d (incluida)
     * @param  string  $hasta  fecha local Y-m-d (incluida)
     */
    public function generar(Zona $zona, string $desde, string $hasta): array
    {
        $tz = config('cuidapp.zona_horaria');
        $inicioPeriodo = CarbonImmutable::parse($desde, $tz)->startOfDay();
        $finPeriodo = CarbonImmutable::parse($hasta, $tz)->addDay()->startOfDay();

        $ventanas = $this->ventanasDeCobertura($zona, $inicioPeriodo, $finPeriodo);

        $rondines = $zona->rondines()
            ->with(['puntoControl', 'vigilador'])
            ->whereBetween('registrado_en', [$inicioPeriodo->utc(), $finPeriodo->utc()])
            ->orderBy('registrado_en')
            ->get();

        $incidentes = $zona->incidentes()
            ->with('vigilador')
            ->whereBetween('registrado_en', [$inicioPeriodo->utc(), $finPeriodo->utc()])
            ->orderBy('registrado_en')
            ->get();

        $puntos = PuntoControl::where('zona_id', $zona->id)
            ->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $rondines->pluck('punto_control_id')))
            ->orderBy('nombre')
            ->get()
            ->map(fn (PuntoControl $punto) => $this->resumenDelPunto(
                $punto,
                $rondines->where('punto_control_id', $punto->id)->values(),
                $ventanas,
            ));

        $esperados = $puntos->sum('esperados');
        $cumplidos = $puntos->sum('cumplidos');

        return [
            'zona' => $zona,
            'empresa' => config('cuidapp.empresa_nombre'),
            'desde' => $inicioPeriodo,
            'hasta' => $finPeriodo->subDay(),
            'ventanas' => $ventanas,
            'puntos' => $puntos,
            'rondines' => $rondines,
            'incidentes' => $incidentes,
            'totales' => [
                'rondines' => $rondines->count(),
                'esperados' => $esperados,
                'cumplidos' => $cumplidos,
                'porcentaje' => $esperados > 0 ? (int) round($cumplidos * 100 / $esperados) : null,
                'huecos' => $puntos->sum(fn ($p) => count($p['huecos'])),
                'incidentes' => $incidentes->count(),
            ],
        ];
    }

    /**
     * Horarios en que algún contrato del predio pedía guardia, unidos y
     * recortados al periodo y a "ahora" (el futuro todavía no cuenta).
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function ventanasDeCobertura(Zona $zona, CarbonImmutable $inicioPeriodo, CarbonImmutable $finPeriodo): array
    {
        $tz = config('cuidapp.zona_horaria');
        $horarios = config('cuidapp.rondines.horarios');
        $ahora = CarbonImmutable::now($tz);
        $limite = $finPeriodo->min($ahora);

        $contratos = Contrato::where('zona_id', $zona->id)
            ->whereIn('status', ['active', 'finished'])
            ->get();

        $ventanas = [];
        foreach ($contratos as $contrato) {
            $horario = $horarios[$contrato->tipoNormalizado()] ?? null;
            if (! $horario || ! $contrato->start_date) {
                continue;
            }

            $inicioContrato = CarbonImmutable::parse($contrato->start_date)->setTimezone($tz)->startOfDay();
            $finContrato = $contrato->end_date
                ? CarbonImmutable::parse($contrato->end_date)->setTimezone($tz)->endOfDay()
                : $limite;

            // Empezamos un día antes: el turno nocturno del día anterior
            // termina dentro del periodo.
            for ($dia = $inicioPeriodo->subDay(); $dia->lt($finPeriodo); $dia = $dia->addDay()) {
                [$hi, $hf] = $horario;
                $inicio = $dia->setTimeFromTimeString($hi);
                $fin = $dia->setTimeFromTimeString($hf);
                if ($fin->lte($inicio)) {
                    $fin = $fin->addDay();
                }

                $inicio = $inicio->max($inicioPeriodo)->max($inicioContrato);
                $fin = $fin->min($limite)->min($finContrato);

                if ($fin->gt($inicio)) {
                    $ventanas[] = [$inicio, $fin];
                }
            }
        }

        return $this->unir($ventanas);
    }

    private function resumenDelPunto(PuntoControl $punto, Collection $rondines, array $ventanas): array
    {
        $frecuencia = max(1, $punto->frecuencia_minutos);
        $tz = config('cuidapp.zona_horaria');
        $creado = CarbonImmutable::parse($punto->created_at)->setTimezone($tz);
        $horas = $rondines->map(fn ($r) => CarbonImmutable::parse($r->registrado_en)->setTimezone($tz));

        $esperados = 0;
        $cumplidos = 0;
        $huecos = [];

        foreach ($ventanas as [$inicio, $fin]) {
            // Un punto creado a mitad del periodo no tiene huecos antes de existir.
            $inicio = $inicio->max($creado);
            if ($fin->lte($inicio)) {
                continue;
            }

            // Pasadas esperadas: bloques de "frecuencia" minutos. Un bloque
            // cuenta como cumplido si tuvo al menos un rondín. El último bloque
            // incompleto solo cuenta si ya tuvo rondín (no castigamos lo que
            // todavía no termina).
            for ($bloque = $inicio; $bloque->lt($fin); $bloque = $bloque->addMinutes($frecuencia)) {
                $finBloque = $bloque->addMinutes($frecuencia)->min($fin);
                $hubo = $horas->contains(fn ($h) => $h->gte($bloque) && $h->lt($finBloque));
                $completo = $finBloque->diffInMinutes($bloque, true) >= $frecuencia;

                if ($completo || $hubo) {
                    $esperados++;
                    $cumplidos += $hubo ? 1 : 0;
                }
            }

            // Huecos: tramos sin rondín más largos que la frecuencia.
            $marcas = $horas->filter(fn ($h) => $h->gte($inicio) && $h->lte($fin))->values()->all();
            $puntosDeCorte = array_merge([$inicio], $marcas, [$fin]);
            for ($i = 0; $i < count($puntosDeCorte) - 1; $i++) {
                $a = $puntosDeCorte[$i];
                $b = $puntosDeCorte[$i + 1];
                $minutos = (int) floor($a->diffInMinutes($b, true));
                if ($minutos > $frecuencia) {
                    $huecos[] = ['desde' => $a, 'hasta' => $b, 'minutos' => $minutos];
                }
            }
        }

        return [
            'punto' => $punto,
            'rondines' => $rondines,
            'esperados' => $esperados,
            'cumplidos' => $cumplidos,
            'porcentaje' => $esperados > 0 ? (int) round($cumplidos * 100 / $esperados) : null,
            'huecos' => $huecos,
            'ultimo' => $horas->last(),
        ];
    }

    /** Une ventanas que se enciman (dos contratos en el mismo horario). */
    private function unir(array $ventanas): array
    {
        usort($ventanas, fn ($x, $y) => $x[0] <=> $y[0]);
        $unidas = [];
        foreach ($ventanas as $v) {
            $ultima = count($unidas) - 1;
            if ($ultima >= 0 && $v[0]->lte($unidas[$ultima][1])) {
                $unidas[$ultima][1] = $unidas[$ultima][1]->max($v[1]);
            } else {
                $unidas[] = $v;
            }
        }

        return $unidas;
    }
}
