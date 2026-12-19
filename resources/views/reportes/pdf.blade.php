{{-- PDF del reporte (dompdf). dompdf entiende CSS sencillo: tablas sí, flex y grid no. --}}
@php
    $tz = config('cuidapp.zona_horaria');
    $hora = fn ($f) => $f->copy()->setTimezone($tz)->format('H:i');
    $dia = fn ($f) => $f->copy()->setTimezone($tz)->locale('es')->isoFormat('ddd D MMM');
    $duracion = function (int $m) { $h = intdiv($m, 60); $r = $m % 60; return $h ? ($r ? "{$h} h {$r} min" : "{$h} h") : "{$r} min"; };
    $periodo = $desde->locale('es')->isoFormat('D [de] MMMM').' al '.$hasta->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    $huecos = $puntos->flatMap(fn ($p) => collect($p['huecos'])->map(fn ($h) => $h + ['punto' => $p['punto']->nombre]))->sortByDesc('minutos')->values();
    $porDia = $rondines->groupBy(fn ($r) => $r->registrado_en->copy()->setTimezone($tz)->format('Y-m-d'))->sortKeys();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de vigilancia · {{ $zona->name }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #111827; }
        h1 { font-size: 20px; margin: 2px 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; }
        .empresa { color: #1d4ed8; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; font-size: 10px; }
        .gris { color: #6b7280; }
        .demo { background: #ede9fe; color: #5b21b6; padding: 2px 6px; font-weight: bold; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: #6b7280; font-weight: normal; padding: 4px; border-bottom: 1px solid #e5e7eb; }
        td { padding: 4px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .tarjetas td { background: #f9fafb; border: 4px solid #fff; padding: 8px; width: 25%; }
        .numero { font-size: 18px; font-weight: bold; }
        .rojo { color: #b91c1c; } .verde { color: #15803d; } .ambar { color: #b45309; }
        .incidente { border: 1px solid #fecaca; background: #fef2f2; margin-bottom: 8px; page-break-inside: avoid; }
        .pie { margin-top: 18px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="empresa">{{ $empresa }}</div>
    <h1>Reporte de vigilancia</h1>
    <div>{{ $zona->name }} · del {{ $periodo }}</div>
    @if ($zona->es_demo)<p><span class="demo">DATOS DE DEMOSTRACIÓN</span></p>@endif
    <p class="gris">Generado el {{ now()->setTimezone($tz)->format('d/m/Y H:i') }} (hora de {{ config('cuidapp.zona_horaria_nombre') }}).</p>

    <table class="tarjetas">
        <tr>
            <td><div class="gris">Rondines registrados</div><div class="numero">{{ $totales['rondines'] }}</div></td>
            <td><div class="gris">Cumplimiento</div>
                <div class="numero {{ $totales['porcentaje'] === null ? '' : ($totales['porcentaje'] >= 90 ? 'verde' : ($totales['porcentaje'] >= 60 ? 'ambar' : 'rojo')) }}">{{ $totales['porcentaje'] === null ? '—' : $totales['porcentaje'].'%' }}</div>
                <div class="gris">{{ $totales['cumplidos'] }} de {{ $totales['esperados'] }} pasadas</div></td>
            <td><div class="gris">Huecos sin rondín</div><div class="numero">{{ $totales['huecos'] }}</div></td>
            <td><div class="gris">Incidentes</div><div class="numero {{ $totales['incidentes'] ? 'rojo' : '' }}">{{ $totales['incidentes'] }}</div></td>
        </tr>
    </table>

    <h2>Puntos de control</h2>
    <table>
        <tr><th>Punto</th><th>Ubicación</th><th>Frecuencia</th><th>Pasadas</th><th>Huecos</th><th>Último rondín</th></tr>
        @foreach ($puntos as $p)
            <tr>
                <td>{{ $p['punto']->nombre }}</td>
                <td class="gris">{{ number_format($p['punto']->latitud, 5) }}, {{ number_format($p['punto']->longitud, 5) }} (radio {{ $p['punto']->radio_metros }} m)</td>
                <td>cada {{ $p['punto']->frecuencia_minutos }} min</td>
                <td>{{ $p['cumplidos'] }} / {{ $p['esperados'] }}{{ $p['porcentaje'] !== null ? ' ('.$p['porcentaje'].'%)' : '' }}</td>
                <td>{{ count($p['huecos']) }}</td>
                <td>{{ $p['ultimo'] ? $dia($p['ultimo']).', '.$hora($p['ultimo']) : '—' }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Rondines por día</h2>
    @if ($porDia->isEmpty())
        <p class="gris">No hubo rondines en el periodo.</p>
    @else
        <table>
            <tr><th>Día</th><th>Rondines</th><th>Primero</th><th>Último</th></tr>
            @foreach ($porDia as $fecha => $lista)
                <tr>
                    <td>{{ ucfirst(\Carbon\Carbon::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM')) }}</td>
                    <td>{{ $lista->count() }}</td>
                    <td>{{ $hora($lista->first()->registrado_en) }}</td>
                    <td>{{ $hora($lista->last()->registrado_en) }}</td>
                </tr>
            @endforeach
        </table>
        <p class="gris">Cada rondín tiene su foto con hora, lugar y guardia impresos; se ven en el enlace del reporte.</p>
    @endif

    <h2>Huecos (más largos primero)</h2>
    @if ($huecos->isEmpty())
        <p class="verde">Sin huecos en el periodo.</p>
    @else
        <table>
            <tr><th>Punto</th><th>Desde</th><th>Hasta</th><th>Duración</th></tr>
            @foreach ($huecos->take(40) as $h)
                <tr><td>{{ $h['punto'] }}</td><td>{{ $dia($h['desde']) }} {{ $hora($h['desde']) }}</td><td>{{ $dia($h['hasta']) }} {{ $hora($h['hasta']) }}</td><td class="rojo">{{ $duracion($h['minutos']) }}</td></tr>
            @endforeach
        </table>
        @if ($huecos->count() > 40)<p class="gris">y {{ $huecos->count() - 40 }} huecos más, menores a los listados.</p>@endif
    @endif

    <h2>Incidentes</h2>
    @forelse ($incidentes as $incidente)
        <table class="incidente">
            <tr>
                @if (isset($miniaturas[$incidente->id]))
                    <td style="width: 210px;"><img src="{{ $miniaturas[$incidente->id] }}" style="width: 200px;"></td>
                @endif
                <td>
                    <strong class="rojo">{{ $incidente->tipoLegible() }}</strong><br>
                    {{ ucfirst($dia($incidente->registrado_en)) }}, {{ $hora($incidente->registrado_en) }} · {{ $incidente->vigilador?->nombreParaFoto() }}<br>
                    @if ($incidente->nota)<br>{{ $incidente->nota }}@endif
                </td>
            </tr>
        </table>
    @empty
        <p class="verde">Sin incidentes en el periodo.</p>
    @endforelse

    <div class="pie">
        Cómo se verifica: cada rondín se registra solo dentro del radio del punto y con foto tomada en el momento. La hora es la del
        servidor, no la del celular. Los huecos cuentan solo dentro del horario contratado. CuidApp no es un servicio de emergencias:
        si alguien está en peligro, llama al 911.
    </div>
</body>
</html>
