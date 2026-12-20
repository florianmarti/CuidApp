<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Puntos de control por predio</h2>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8">
        <div class="overflow-x-auto">
        <table class="min-w-full rounded-lg bg-gray-800 text-sm">
            <thead>
                <tr class="border-b border-gray-700 text-left">
                    <th class="px-4 py-3">Predio</th>
                    <th class="px-4 py-3">Dueño</th>
                    <th class="px-4 py-3">Puntos activos</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zonas as $zona)
                    <tr class="border-b border-gray-700">
                        <td class="px-4 py-3">{{ $zona->name }} @if ($zona->es_demo)<span class="ms-1 rounded bg-purple-800 px-1 text-xs">demo</span>@endif</td>
                        <td class="px-4 py-3">{{ $zona->user?->name }}</td>
                        <td class="px-4 py-3">{{ $zona->puntos_activos }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.puntos.index', $zona) }}" class="text-blue-400 hover:underline">Ver mapa</a>
                            · <a href="{{ route('admin.reportes.index', ['zona_id' => $zona->id]) }}" class="text-blue-400 hover:underline">Reporte</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-gray-400">Todavía no hay predios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
</x-app-layout>
