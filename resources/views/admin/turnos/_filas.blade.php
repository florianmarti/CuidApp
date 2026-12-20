{{-- Filas de "Turnos ahora". El panel las vuelve a pedir cada 60 segundos. --}}
@php
    $tz = config('cuidapp.zona_horaria');
    $hora = fn ($m) => $m?->copy()->setTimezone($tz)->format('H:i');
    $diaHora = fn ($m) => $m?->copy()->setTimezone($tz)->format('d/m H:i');
    $predios = \App\Models\Zona::query()
        ->with(['turnoAbierto.vigilador', 'turnoAbierto.relevoEnCurso.entrante', 'turnoAbierto.relevoEnCurso.reportePor'])
        ->withCount([
            'contratos as guardias_vigentes' => fn ($q) => $q->vigente(),
            'contratos as contratos_en_curso' => fn ($q) => $q->whereIn('status', ['pending', 'offered', 'active']),
        ])
        ->orderBy('name')
        ->get();
@endphp

<p class="mb-3 text-xs text-gray-400">Actualizado a las {{ now()->setTimezone($tz)->format('H:i') }} · se actualiza solo cada minuto.</p>

@if ($predios->isEmpty())
    <p class="text-gray-300">Todavía no hay predios.</p>
@else
    <ul class="divide-y divide-gray-700">
        @foreach ($predios as $predio)
            @php
                $turno = $predio->turnoAbierto;
                $relevo = $turno?->relevoEnCurso;
                $retraso = $turno ? $turno->minutosDeRetraso() : 0;
                [$estado, $tono] = match (true) {
                    $relevo && in_array($relevo->estado, ['rechazado', 'pide_autorizacion'], true) => [\App\Models\Relevo::ESTADOS[$relevo->estado].': decide tú', 'bg-[#D71200] text-white'],
                    (bool) $relevo => [\App\Models\Relevo::ESTADOS[$relevo->estado], 'bg-yellow-500 text-gray-900'],
                    $turno && $retraso > 0 => ["Relevo atrasado {$retraso} min", 'bg-[#D71200] text-white'],
                    (bool) $turno => ['En la zona', 'bg-green-600 text-white'],
                    $predio->guardias_vigentes > 0 => ['Sin guardia en la zona', 'bg-[#D71200] text-white'],
                    default => ['Sin guardias asignados', 'bg-gray-600 text-white'],
                };
            @endphp
            <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="font-semibold text-white">
                        {{ $predio->name }}
                        <span class="ms-2 inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $tono }}">{{ $estado }}</span>
                    </p>
                    <p class="mt-1 text-sm text-gray-300">
                        @if ($turno)
                            {{ $turno->vigilador?->name }} está en la zona desde {{ $diaHora($turno->inicio_en) }}. Relevo: {{ $diaHora($turno->relevo_programado_en) }}.
                            @if ($relevo)
                                {{ $relevo->entrante?->name }} llegó a las {{ $hora($relevo->llegada_en) }}.
                                @switch($relevo->estado)
                                    @case('esperando_reporte') Falta el reporte de entrega de {{ $turno->vigilador?->name }}. @break
                                    @case('esperando_aceptacion') {{ $turno->vigilador?->name }} entregó su reporte; falta que {{ $relevo->entrante?->name }} lo acepte. @break
                                    @case('rechazado') {{ $relevo->entrante?->name }} no aceptó la entrega: {{ $relevo->rechazo_motivo }} @break
                                    @case('pide_autorizacion') {{ $relevo->entrante?->name }} pide recibir sin reporte de {{ $turno->vigilador?->name }}. @break
                                @endswitch
                            @endif
                        @elseif ($predio->guardias_vigentes > 0)
                            Nadie ha marcado su entrada.
                        @else
                            Asigna un guardia para empezar.
                        @endif
                        <span class="text-gray-400">· Hora de relevo {{ $predio->horaRelevo() }}</span>
                    </p>
                    @if ($relevo && in_array($relevo->estado, ['rechazado', 'pide_autorizacion'], true))
                        <div class="mt-2 rounded-md bg-gray-900 p-3 text-sm text-gray-200">
                            <p class="font-semibold">Reporte de {{ $relevo->reportePor?->name ?? 'entrega' }}: {{ $relevo->reporte_con_novedades ? 'con novedades' : 'sin novedades' }}</p>
                            @if ($relevo->reporte_texto)<p class="mt-1 whitespace-pre-line">{{ $relevo->reporte_texto }}</p>@endif
                            @if ($relevo->reporte_foto_path)<a href="{{ route('relevos.foto', $relevo) }}" target="_blank" class="mt-1 inline-block text-blue-300 underline">Ver foto</a>@endif
                            <form method="POST" action="{{ route('admin.relevos.autorizar', $relevo) }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input name="nota" required minlength="3" maxlength="500" placeholder="Nota para autorizar (obligatoria)"
                                       class="w-full rounded-md border-gray-600 bg-gray-800 text-sm text-gray-100">
                                <button type="submit" class="whitespace-nowrap rounded-md bg-green-600 px-3 py-1 font-semibold text-white">Autorizar la entrega</button>
                            </form>
                            @if ($relevo->estado === 'rechazado')
                                <form method="POST" action="{{ route('admin.relevos.pedir-reporte', $relevo) }}" class="mt-2 flex flex-col gap-2 sm:flex-row">
                                    @csrf
                                    <input name="nota" maxlength="500" placeholder="Qué debe corregir (opcional)"
                                           class="w-full rounded-md border-gray-600 bg-gray-800 text-sm text-gray-100">
                                    <button type="submit" class="whitespace-nowrap rounded-md border border-gray-500 px-3 py-1 text-gray-200">Pedir otro reporte</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    @if ($predio->contratos_en_curso < 2)
                        <a href="{{ route('admin.offer', $predio) }}" class="rounded-md border border-gray-600 px-3 py-1 text-sm text-gray-200 hover:border-gray-400">
                            {{ $predio->contratos_en_curso === 0 ? 'Asignar guardia' : 'Asignar relevo' }}
                        </a>
                    @endif
                    @if ($turno)
                        <details class="rounded-md border border-gray-600 px-3 py-1 text-sm text-gray-200">
                            <summary class="cursor-pointer">Cerrar turno</summary>
                            <form method="POST" action="{{ route('admin.turnos.cerrar', $turno) }}" class="mt-2 space-y-2">
                                @csrf
                                <input name="nota" required minlength="3" maxlength="500" placeholder="Motivo (obligatorio)"
                                       class="w-full rounded-md border-gray-600 bg-gray-900 text-sm text-gray-100">
                                <button type="submit" class="w-full rounded-md bg-[#D71200] px-3 py-1 font-semibold text-white">Cerrar el turno de {{ $turno->vigilador?->name }}</button>
                            </form>
                        </details>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
