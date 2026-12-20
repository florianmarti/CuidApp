<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Clientes</h2>
    </x-slot>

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
                    Quien contrata el servicio, con sus predios, modalidad y cuota. Desde cada cliente asignas los guardias de sus predios. Un cliente que pidió demo en la portada se agrega con "Convertir en cliente" en Solicitudes de demo.
                </p>
                <a href="{{ route('admin.clientes.create') }}" class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Nuevo cliente</a>
            </div>

            @if ($clientes->isEmpty())
                <p class="rounded-lg bg-gray-800 p-6 text-gray-300">Todavía no hay clientes.</p>
            @else
                <div class="overflow-x-auto rounded-lg bg-gray-800">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead><tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-400">Cliente</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-400">Contrato</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-400">Predios</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-400">Cuota mensual</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-700">
                            @foreach ($clientes as $cliente)
                                @php($vigente = $cliente->contratoVigente())
                                <tr>
                                    <td class="px-4 py-3 align-top">
                                        <a href="{{ route('admin.clientes.show', $cliente) }}" class="font-semibold text-white underline decoration-gray-500 hover:decoration-white">{{ $cliente->nombre }}</a>
                                        @if ($cliente->empresa)<span class="block text-sm text-gray-400">{{ $cliente->empresa }}</span>@endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-gray-100">
                                        @if ($vigente)
                                            {{ \App\Models\ContratoServicio::ESTADOS[$vigente->estado] }} · {{ $vigente->modalidad }}
                                        @else
                                            <span class="text-gray-400">Sin contrato vigente</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-gray-100">{{ $vigente?->zonas->pluck('name')->join(', ') ?: 'Sin predios' }}</td>
                                    <td class="px-4 py-3 align-top whitespace-nowrap text-gray-100" style="font-family: 'IBM Plex Mono', ui-monospace, monospace">
                                        {{ $vigente?->cuota_mensual !== null ? '$'.number_format((float) $vigente->cuota_mensual, 2) : 'Sin dato' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
