{{-- Filas de "Turnos ahora". El panel las vuelve a pedir cada 60 segundos. --}}
@php
    $tz = config('cuidapp.zona_horaria');
    $hora = fn ($m) => $m?->copy()->setTimezone($tz)->format('H:i');
    $diaHora = fn ($m) => $m?->copy()->setTimezone($tz)->format('d/m H:i');
    $predios = \App\Models\Zona::query()
        ->with(['turnoAbierto.vigilador', 'turnoAbierto.relevoEsperando.entrante'])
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
                $relevo = $turno?->relevoEsperando;
                $retraso = $turno ? $turno->minutosDeRetraso() : 0;
                [$estado, $tono] = match (true) {
                    $turno && $relevo => ['Relevo en curso', 'bg-yellow-500 text-gray-900'],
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
                                {{ $relevo->entrante?->name }} llegó a las {{ $hora($relevo->llegada_en) }} y falta que {{ $turno->vigilador?->name }} entregue.
                            @endif
                        @elseif ($predio->guardias_vigentes > 0)
                            Nadie ha marcado su entrada.
                        @else
                            Asigna un guardia para empezar.
                        @endif
                        <span class="text-gray-400">· Hora de relevo {{ $predio->horaRelevo() }}</span>
                    </p>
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
