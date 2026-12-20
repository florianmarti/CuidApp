<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Guardias asignados</h2>
    </x-slot>

    @php
        $th = 'px-4 py-3 text-left text-xs font-medium text-gray-400';
        $td = 'px-4 py-3 text-gray-100 align-top';
        $f = fn ($d) => $d?->format('d/m/Y') ?? 'Sin definir';
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-700 p-3 text-white">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-700 p-3 text-white">{{ session('error') }}</div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-sm text-gray-400">
                    Aquí decides qué guardia cuida cada predio, con qué turno y hasta cuándo. El guardia queda asignado cuando acepta en su panel. Esto no es el contrato con el cliente.
                </p>
                <a href="{{ route('admin.contratos.create') }}" class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Asignar guardia</a>
            </div>

            {{-- Activos --}}
            <section class="overflow-hidden rounded-lg bg-gray-800 shadow-sm">
                <div class="p-5">
                    <h3 class="mb-3 text-lg font-semibold text-white">Cuidando ahora ({{ $contratosActivos->count() }})</h3>
                    @if ($contratosActivos->isEmpty())
                        <p class="text-gray-300">Ningún guardia está asignado todavía.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-700">
                                <thead><tr>
                                    <th class="{{ $th }}">Predio</th><th class="{{ $th }}">Guardia</th><th class="{{ $th }}">Turno</th>
                                    <th class="{{ $th }}">Desde</th><th class="{{ $th }}">Hasta</th><th class="{{ $th }}"></th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-700">
                                    @foreach ($contratosActivos as $contrato)
                                        <tr>
                                            <td class="{{ $td }}">{{ $contrato->zona?->name }}<span class="block text-xs text-gray-400">{{ $contrato->zona?->user?->name }}</span></td>
                                            <td class="{{ $td }}">
                                                {{ $contrato->vigilador->name ?? 'Sin asignar' }}
                                                @if ($contrato->vigilador)
                                                    <x-estado-guardia :guardia="$contrato->vigilador" class="ms-1" />
                                                    @unless ($contrato->vigilador->estaActivo())
                                                        <span class="block text-xs text-yellow-300">No puede registrar rondines en este predio.</span>
                                                    @endunless
                                                @endif
                                            </td>
                                            <td class="{{ $td }}">{{ $contrato->type }}</td>
                                            <td class="{{ $td }} whitespace-nowrap">{{ $f($contrato->start_date) }}</td>
                                            <td class="{{ $td }} whitespace-nowrap">{{ $f($contrato->end_date) }}</td>
                                            <td class="{{ $td }} whitespace-nowrap text-right">
                                                <a href="{{ route('admin.contratos.edit', $contrato) }}" class="rounded border border-gray-500 px-3 py-1 text-sm text-gray-100 hover:border-gray-300">Editar o terminar</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Ofertas sin respuesta --}}
            <section class="overflow-hidden rounded-lg bg-gray-800 shadow-sm">
                <div class="p-5">
                    <h3 class="mb-3 text-lg font-semibold text-white">Esperando que el guardia acepte ({{ $contratosOfertados->count() }})</h3>
                    @if ($contratosOfertados->isEmpty())
                        <p class="text-gray-300">No hay ofertas sin respuesta.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-700">
                                <thead><tr>
                                    <th class="{{ $th }}">Predio</th><th class="{{ $th }}">Guardia</th><th class="{{ $th }}">Turno</th>
                                    <th class="{{ $th }}">Fechas</th><th class="{{ $th }}"></th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-700">
                                    @foreach ($contratosOfertados as $contrato)
                                        <tr>
                                            <td class="{{ $td }}">{{ $contrato->zona?->name }}</td>
                                            <td class="{{ $td }}">{{ $contrato->vigilador->name ?? 'Sin asignar' }}</td>
                                            <td class="{{ $td }}">{{ $contrato->type }}</td>
                                            <td class="{{ $td }} whitespace-nowrap">{{ $f($contrato->start_date) }} al {{ $f($contrato->end_date) }}</td>
                                            <td class="{{ $td }} whitespace-nowrap text-right">
                                                <a href="{{ route('admin.contratos.edit', $contrato) }}" class="rounded border border-gray-500 px-3 py-1 text-sm text-gray-100 hover:border-gray-300">Editar</a>
                                                <form method="POST" action="{{ route('admin.contratos.destroy', $contrato) }}" class="inline" onsubmit="return confirm('¿Cancelar esta oferta? Se le avisa al guardia.')">
                                                    @csrf @method('DELETE')
                                                    <button class="ms-2 rounded border border-red-500 px-3 py-1 text-sm text-red-300 hover:bg-red-900/40">Cancelar oferta</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Solicitudes de dueños --}}
            <section class="overflow-hidden rounded-lg bg-gray-800 shadow-sm">
                <div class="p-5">
                    <h3 class="mb-3 text-lg font-semibold text-white">Dueños que piden guardia ({{ $contratosPendientes->count() }})</h3>
                    @if ($contratosPendientes->isEmpty())
                        <p class="text-gray-300">No hay solicitudes pendientes.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-700">
                                <thead><tr>
                                    <th class="{{ $th }}">Predio</th><th class="{{ $th }}">Dueño</th><th class="{{ $th }}">Turno pedido</th><th class="{{ $th }}"></th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-700">
                                    @foreach ($contratosPendientes as $contrato)
                                        <tr>
                                            <td class="{{ $td }}">{{ $contrato->zona?->name }}</td>
                                            <td class="{{ $td }}">{{ $contrato->zona?->user?->name }}</td>
                                            <td class="{{ $td }}">{{ $contrato->type }}</td>
                                            <td class="{{ $td }} whitespace-nowrap text-right">
                                                <a href="{{ route('admin.contratos.create', ['zona' => $contrato->zona_id]) }}" class="rounded-md bg-[#D71200] px-3 py-1 text-sm font-semibold text-white hover:bg-red-700">Asignar guardia</a>
                                                <form method="POST" action="{{ route('admin.contratos.destroy', $contrato) }}" class="inline" onsubmit="return confirm('¿Cerrar esta solicitud? Se le avisa al dueño.')">
                                                    @csrf @method('DELETE')
                                                    <button class="ms-2 rounded border border-red-500 px-3 py-1 text-sm text-red-300 hover:bg-red-900/40">Cerrar solicitud</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Historial --}}
            <section class="overflow-hidden rounded-lg bg-gray-800 shadow-sm">
                <div class="p-5">
                    <h3 class="mb-1 text-lg font-semibold text-white">Historial</h3>
                    <p class="mb-3 text-sm text-gray-400">Las asignaciones terminadas no se borran: ahí quedan sus rondines y relevos.</p>
                    @php $historial = $contratosFinalizados->concat($contratosRechazados); @endphp
                    @if ($historial->isEmpty())
                        <p class="text-gray-300">Todavía no hay asignaciones terminadas.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-700">
                                <thead><tr>
                                    <th class="{{ $th }}">Predio</th><th class="{{ $th }}">Guardia</th><th class="{{ $th }}">Turno</th>
                                    <th class="{{ $th }}">Fechas</th><th class="{{ $th }}">Cómo terminó</th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-700">
                                    @foreach ($historial as $contrato)
                                        <tr>
                                            <td class="{{ $td }}">{{ $contrato->zona?->name }}</td>
                                            <td class="{{ $td }}">{{ $contrato->vigilador->name ?? 'Sin asignar' }}</td>
                                            <td class="{{ $td }}">{{ $contrato->type }}</td>
                                            <td class="{{ $td }} whitespace-nowrap">{{ $f($contrato->start_date) }} al {{ $f($contrato->end_date) }}</td>
                                            <td class="{{ $td }} text-sm">
                                                @if ($contrato->status === 'rejected')
                                                    Rechazada
                                                @elseif ($contrato->motivo_fin)
                                                    Terminada por {{ $contrato->terminadoPor?->name ?? 'el administrador' }}: {{ $contrato->motivo_fin }}
                                                @else
                                                    Venció en su fecha
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
