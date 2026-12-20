<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Relevos</h2>
    </x-slot>

    @php
        $tz = config('cuidapp.zona_horaria');
        $dh = fn ($m) => $m?->copy()->setTimezone($tz)->format('d/m H:i');
        $horas = function (int $min) {
            $signo = $min < 0 ? '-' : '';
            $min = abs($min);
            return $signo.intdiv($min, 60).' h '.str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT).' min';
        };
        $anterior = $mes->subMonth()->format('Y-m');
        $siguiente = $mes->addMonth()->format('Y-m');
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-700 p-3 text-white">{{ session('status') }}</div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-400">
                    Cada relevo guarda la hora en que tocaba, la hora real y la diferencia. Si el que entra llega tarde, esos minutos van a su cargo y a favor del que se quedó de más.
                </p>
                <div class="flex items-center gap-2 text-sm">
                    <a href="{{ route('admin.relevos', ['mes' => $anterior]) }}" class="rounded border border-gray-600 px-3 py-1 text-gray-200 hover:border-gray-400">Mes anterior</a>
                    <span class="font-semibold text-white">{{ ucfirst($mes->locale('es')->isoFormat('MMMM YYYY')) }}</span>
                    <a href="{{ route('admin.relevos', ['mes' => $siguiente]) }}" class="rounded border border-gray-600 px-3 py-1 text-gray-200 hover:border-gray-400">Mes siguiente</a>
                </div>
            </div>

            <section class="rounded-lg bg-gray-800 p-4">
                <h3 class="mb-3 text-lg font-semibold text-white">Balance del mes por guardia</h3>
                @if ($balance->isEmpty())
                    <p class="text-gray-300">No hubo relevos este mes.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-700 text-left text-gray-400">
                                    <th class="px-3 py-2">Guardia</th>
                                    <th class="px-3 py-2">Relevos</th>
                                    <th class="px-3 py-2">Llegó tarde (total)</th>
                                    <th class="px-3 py-2">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($balance as $fila)
                                    <tr class="border-b border-gray-700">
                                        <td class="px-3 py-2 text-white">{{ $fila['guardia']?->name ?? 'Guardia borrado' }}</td>
                                        <td class="px-3 py-2">{{ $fila['relevos'] }}</td>
                                        <td class="px-3 py-2">{{ $fila['minutos_tarde'] > 0 ? $horas($fila['minutos_tarde']) : '—' }}</td>
                                        <td class="px-3 py-2 font-semibold {{ $fila['balance'] > 0 ? 'text-green-300' : ($fila['balance'] < 0 ? 'text-red-300' : 'text-gray-300') }}">
                                            @if ($fila['balance'] > 0)
                                                {{ $horas($fila['balance']) }} a su favor
                                            @elseif ($fila['balance'] < 0)
                                                {{ $horas(-$fila['balance']) }} en contra
                                            @else
                                                Parejo
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-gray-400">A su favor: cubrió tiempo de más (esperó a su relevo o llegó antes a relevar). En contra: llegó tarde o se fue antes. Los relevos fuera de horario no cuentan, salvo que los valides.</p>
                @endif
            </section>

            <section class="rounded-lg bg-gray-800 p-4">
                <h3 class="mb-3 text-lg font-semibold text-white">Relevos</h3>
                @if ($relevos->isEmpty())
                    <p class="text-gray-300">No hubo relevos este mes.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-700 text-left text-gray-400">
                                    <th class="px-3 py-2">Predio</th>
                                    <th class="px-3 py-2">Sale</th>
                                    <th class="px-3 py-2">Entra</th>
                                    <th class="px-3 py-2">Tocaba</th>
                                    <th class="px-3 py-2">Se hizo</th>
                                    <th class="px-3 py-2">Diferencia</th>
                                    <th class="px-3 py-2">Reporte</th>
                                    <th class="px-3 py-2">Recibió</th>
                                    <th class="px-3 py-2">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($relevos as $r)
                                    <tr class="border-b border-gray-700">
                                        <td class="px-3 py-2 text-white">{{ $r->zona?->name }}</td>
                                        <td class="px-3 py-2">{{ $r->saliente?->name }}</td>
                                        <td class="px-3 py-2">{{ $r->entrante?->name }}</td>
                                        <td class="px-3 py-2">{{ $dh($r->programado_en) }}</td>
                                        <td class="px-3 py-2">{{ $dh($r->realizado_en) }}</td>
                                        <td class="px-3 py-2 {{ $r->diferencia_min > 0 ? 'text-red-300' : 'text-gray-200' }}">{{ $r->diferenciaTexto() }}</td>
                                        <td class="px-3 py-2">
                                            @if ($r->reporte_con_novedades === null)
                                                <span class="text-gray-400">Sin reporte</span>
                                            @else
                                                <span class="{{ $r->reporte_con_novedades ? 'text-yellow-300' : 'text-gray-200' }}">{{ $r->reporte_con_novedades ? 'Con novedades' : 'Sin novedades' }}</span>
                                                @if ($r->reporte_texto)<span class="block max-w-xs truncate text-xs text-gray-400" title="{{ $r->reporte_texto }}">{{ $r->reporte_texto }}</span>@endif
                                                @if ($r->reporte_foto_path)<a href="{{ route('relevos.foto', $r) }}" target="_blank" class="text-xs text-blue-300 underline">Foto</a>@endif
                                                @if ($r->reporte_por_id && (int) $r->reporte_por_id !== (int) $r->saliente_id)<span class="block text-xs text-gray-400">Lo escribió quien entró</span>@endif
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($r->autorizado_por_id)
                                                Autorizó {{ $r->autorizadoPor?->name ?? 'el admin' }}
                                                @if ($r->nota_admin)<span class="block text-xs text-gray-400">{{ $r->nota_admin }}</span>@endif
                                            @elseif ($r->aceptado_en)
                                                Aceptó {{ $dh($r->aceptado_en) }}
                                            @else
                                                <span class="text-gray-400">{{ $r->confirmado_por_saliente ? 'Confirmada' : 'Sin confirmar' }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($r->fuera_de_horario)
                                                <span class="block rounded bg-gray-700 px-2 text-xs text-gray-200">Fuera de horario</span>
                                            @endif
                                            <form method="POST" action="{{ route('admin.relevos.balance', $r) }}" class="mt-1">
                                                @csrf
                                                <input type="hidden" name="cuenta" value="{{ $r->cuenta_en_balance ? 0 : 1 }}">
                                                <button type="submit" class="text-xs text-blue-300 underline">{{ $r->cuenta_en_balance ? 'No contar' : 'Contar en el balance' }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($cerrados->isNotEmpty())
                <section class="rounded-lg bg-gray-800 p-4">
                    <h3 class="mb-3 text-lg font-semibold text-white">Turnos cerrados por el administrador</h3>
                    <ul class="space-y-1 text-sm text-gray-200">
                        @foreach ($cerrados as $t)
                            <li>{{ $dh($t->fin_en) }} · {{ $t->zona?->name }} · {{ $t->vigilador?->name }} · {{ $t->nota_cierre }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
