{{--
    Cuerpo del reporte. Lo usan la vista del admin y el enlace público, para
    que el admin vea exactamente lo mismo que el dueño del predio.
    Recibe: $reporte (GeneradorReporte), $urlFoto(tipo, registro, version), $urlPdf.
--}}
@php
    $tz = config('cuidapp.zona_horaria');
    $hora = fn ($fecha) => $fecha->copy()->setTimezone($tz)->format('H:i');
    $diaLargo = fn ($fecha) => $fecha->copy()->setTimezone($tz)->locale('es')->isoFormat('dddd D [de] MMMM');
    $duracion = function (int $minutos) {
        $h = intdiv($minutos, 60);
        $m = $minutos % 60;
        return $h ? ($m ? "{$h} h {$m} min" : "{$h} h") : "{$m} min";
    };
    $t = $reporte['totales'];
    $zona = $reporte['zona'];
    $periodo = $reporte['desde']->locale('es')->isoFormat('D [de] MMMM').' al '.$reporte['hasta']->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    $puntosMapa = $reporte['puntos']->map(fn ($p) => [
        'nombre' => $p['punto']->nombre, 'lat' => $p['punto']->latitud, 'lng' => $p['punto']->longitud,
        'radio' => $p['punto']->radio_metros, 'porcentaje' => $p['porcentaje'],
    ])->values();
    $porDia = $reporte['rondines']->groupBy(fn ($r) => $r->registrado_en->copy()->setTimezone($tz)->format('Y-m-d'))->sortKeysDesc();
    $huecos = $reporte['puntos']->flatMap(fn ($p) => collect($p['huecos'])->map(fn ($h) => $h + ['punto' => $p['punto']->nombre]))
        ->sortByDesc('minutos')->values();
@endphp

<div class="mx-auto max-w-4xl space-y-6 rounded-xl bg-white p-5 text-gray-900 shadow sm:p-8">
    <header class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">{{ $reporte['empresa'] }}</p>
            <h1 class="text-2xl font-bold">Reporte de vigilancia</h1>
            <p class="text-gray-700">{{ $zona->name }} · del {{ $periodo }}</p>
            @if ($zona->es_demo)
                <p class="mt-2 inline-block rounded bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-800">Datos de demostración</p>
            @endif
        </div>
        @if ($urlPdf)
            <a href="{{ $urlPdf }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Descargar PDF</a>
        @endif
    </header>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg bg-gray-50 p-3">
            <p class="text-xs text-gray-500">Rondines registrados</p>
            <p class="text-2xl font-bold">{{ $t['rondines'] }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 p-3">
            <p class="text-xs text-gray-500">Cumplimiento</p>
            <p class="text-2xl font-bold {{ $t['porcentaje'] === null ? 'text-gray-400' : ($t['porcentaje'] >= 90 ? 'text-green-700' : ($t['porcentaje'] >= 60 ? 'text-amber-600' : 'text-red-700')) }}">
                {{ $t['porcentaje'] === null ? '—' : $t['porcentaje'].'%' }}
            </p>
            <p class="text-xs text-gray-500">{{ $t['cumplidos'] }} de {{ $t['esperados'] }} pasadas</p>
        </div>
        <div class="rounded-lg bg-gray-50 p-3">
            <p class="text-xs text-gray-500">Huecos sin rondín</p>
            <p class="text-2xl font-bold">{{ $t['huecos'] }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 p-3">
            <p class="text-xs text-gray-500">Incidentes</p>
            <p class="text-2xl font-bold {{ $t['incidentes'] ? 'text-red-700' : '' }}">{{ $t['incidentes'] }}</p>
        </div>
    </section>

    @if ($puntosMapa->isNotEmpty())
        <section>
            <h2 class="mb-2 text-lg font-semibold">Mapa de puntos</h2>
            <script type="application/json" id="datos-reporte-puntos">@json($puntosMapa)</script>
            <div id="mapa-reporte" class="h-72 w-full rounded-lg border border-gray-200"></div>
            <p class="mt-1 text-xs text-gray-500">Verde: 90% o más · Ámbar: 60 a 89% · Rojo: menos de 60% · Gris: sin turnos en el periodo.</p>
        </section>
    @endif

    <section>
        <h2 class="mb-2 text-lg font-semibold">Cumplimiento por punto</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-gray-500">
                    <tr><th class="py-2 pe-3">Punto</th><th class="py-2 pe-3">Frecuencia</th><th class="py-2 pe-3">Pasadas</th><th class="py-2 pe-3">Huecos</th><th class="py-2">Último rondín</th></tr>
                </thead>
                <tbody>
                    @forelse ($reporte['puntos'] as $p)
                        <tr class="border-t border-gray-100">
                            <td class="py-2 pe-3 font-medium">{{ $p['punto']->nombre }}@unless ($p['punto']->activo) <span class="text-xs text-gray-400">(desactivado)</span>@endunless</td>
                            <td class="py-2 pe-3">cada {{ $p['punto']->frecuencia_minutos }} min</td>
                            <td class="py-2 pe-3">{{ $p['cumplidos'] }} / {{ $p['esperados'] }}{{ $p['porcentaje'] !== null ? ' ('.$p['porcentaje'].'%)' : '' }}</td>
                            <td class="py-2 pe-3">{{ count($p['huecos']) }}</td>
                            <td class="py-2">{{ $p['ultimo'] ? $p['ultimo']->locale('es')->isoFormat('ddd D, HH:mm') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-3 text-gray-500">Este predio no tiene puntos de control.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2 class="mb-2 text-lg font-semibold">Huecos</h2>
        <p class="mb-2 text-xs text-gray-500">Tramos dentro del horario de guardia en que un punto pasó más tiempo sin rondín que su frecuencia.</p>
        @if ($huecos->isEmpty())
            <p class="text-sm text-green-700">Sin huecos en el periodo.</p>
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($huecos->take(30) as $h)
                    <li class="flex flex-wrap justify-between gap-2 py-1">
                        <span><strong>{{ $h['punto'] }}</strong> · {{ $diaLargo($h['desde']) }}, {{ $hora($h['desde']) }} a {{ $hora($h['hasta']) }}</span>
                        <span class="text-red-700">{{ $duracion($h['minutos']) }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($huecos->count() > 30)
                <p class="mt-1 text-xs text-gray-500">y {{ $huecos->count() - 30 }} huecos más, menores a los listados.</p>
            @endif
        @endif
    </section>

    <section>
        <h2 class="mb-2 text-lg font-semibold">Incidentes</h2>
        @forelse ($reporte['incidentes'] as $incidente)
            <article class="mb-3 flex flex-col gap-3 rounded-lg border border-red-100 bg-red-50 p-3 sm:flex-row">
                <a href="{{ $urlFoto('incidente', $incidente, 'estampada') }}" target="_blank" rel="noopener" class="shrink-0">
                    <img src="{{ $urlFoto('incidente', $incidente) }}" alt="Foto del incidente" loading="lazy" class="h-40 w-full rounded object-cover sm:w-56">
                </a>
                <div class="text-sm">
                    <p class="font-semibold text-red-800">{{ $incidente->tipoLegible() }}</p>
                    <p class="text-gray-700">{{ ucfirst($diaLargo($incidente->registrado_en)) }}, {{ $hora($incidente->registrado_en) }} · {{ $incidente->vigilador?->nombreParaFoto() }}</p>
                    @if ($incidente->nota)
                        <p class="mt-1">{{ $incidente->nota }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-sm text-green-700">Sin incidentes en el periodo.</p>
        @endforelse
    </section>

    <section>
        <h2 class="mb-2 text-lg font-semibold">Rondines con foto</h2>
        @forelse ($porDia as $dia => $rondines)
            <details class="mb-2 rounded-lg border border-gray-200" @if ($loop->first) open @endif>
                <summary class="cursor-pointer px-3 py-2 font-medium">
                    {{ ucfirst(\Carbon\Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM')) }} · {{ $rondines->count() }} rondines
                </summary>
                <div class="grid grid-cols-2 gap-2 p-3 sm:grid-cols-4">
                    @foreach ($rondines as $rondin)
                        <a href="{{ $urlFoto('rondin', $rondin, 'estampada') }}" target="_blank" rel="noopener" class="block text-xs">
                            <img src="{{ $urlFoto('rondin', $rondin) }}" alt="Rondín en {{ $rondin->puntoControl?->nombre }}" loading="lazy" class="aspect-[4/3] w-full rounded object-cover">
                            <span class="mt-1 block font-medium">{{ $hora($rondin->registrado_en) }} · {{ $rondin->puntoControl?->nombre }}</span>
                            <span class="block text-gray-500">{{ $rondin->vigilador?->nombreParaFoto() }} · ±{{ $rondin->precision_m }} m</span>
                        </a>
                    @endforeach
                </div>
            </details>
        @empty
            <p class="text-sm text-gray-500">No hubo rondines en el periodo.</p>
        @endforelse
    </section>

    <footer class="space-y-2 border-t border-gray-200 pt-4 text-xs text-gray-500">
        <p>
            Cómo se verifica: cada rondín se registra solo dentro del radio del punto, con foto tomada en el momento.
            La hora es la del servidor (no la del celular) y sobre cada foto se imprime quién, cuándo y dónde.
            Las horas están en hora de {{ config('cuidapp.zona_horaria_nombre') }}.
        </p>
        <p>
            CuidApp no es un servicio de emergencias. Si alguien está en peligro, llama al 911: el aviso al vigilador no sustituye esa llamada.
        </p>
    </footer>
</div>
