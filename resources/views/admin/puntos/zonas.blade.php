<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Predios y puntos de control</h2>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
        <section class="rounded-lg border border-gray-700 bg-gray-800 p-4 text-sm text-gray-300">
            <h3 class="font-semibold text-white">Cómo se agrega un punto a cuidar</h3>
            <ol class="mt-2 list-decimal space-y-1 ps-5">
                <li>Elige el predio en la lista y toca <strong>Agregar o editar puntos</strong> (o crea uno nuevo abajo).</li>
                <li>En el mapa, toca el lugar exacto del punto (portón, bodega, barda…).</li>
                <li>Ponle nombre, el radio en metros y cada cuántos minutos se revisa, y toca <strong>Guardar punto</strong>.</li>
                <li>Para que un guardia lo vea en <em>Mi turno</em>, el predio necesita un contrato activo con ese guardia.</li>
            </ol>
        </section>

        <div class="overflow-x-auto">
        <table class="min-w-full rounded-lg bg-gray-800 text-sm">
            <thead>
                <tr class="border-b border-gray-700 text-left">
                    <th class="px-4 py-3">Predio</th>
                    <th class="px-4 py-3">Dueño</th>
                    <th class="px-4 py-3">Guardia</th>
                    <th class="px-4 py-3">Puntos activos</th>
                    <th class="px-4 py-3">Hora de relevo</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zonas as $zona)
                    <tr class="border-b border-gray-700">
                        <td class="px-4 py-3">{{ $zona->name }} @if ($zona->es_demo)<span class="ms-1 rounded bg-purple-800 px-1 text-xs">demo</span>@endif</td>
                        <td class="px-4 py-3">{{ $zona->user?->name }}</td>
                        <td class="px-4 py-3 text-sm">
                            @forelse ($zona->contratos as $contrato)
                                <span class="block">{{ $contrato->vigilador?->name ?? 'Sin asignar' }}
                                    @if ($contrato->vigilador)<x-estado-guardia :guardia="$contrato->vigilador" class="ms-1" />@endif
                                </span>
                            @empty
                                <span class="text-yellow-300">Sin guardia</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3">{{ $zona->puntos_activos }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.predios.hora-relevo', $zona) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="time" name="hora_relevo" value="{{ $zona->horaRelevo() }}" required aria-label="Hora de relevo de {{ $zona->name }}"
                                       class="rounded-md border-gray-600 bg-gray-900 px-2 py-1 text-sm text-gray-100">
                                <button type="submit" class="rounded border border-gray-600 px-2 py-1 text-gray-200 hover:border-gray-400">Guardar</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                <a href="{{ route('admin.puntos.index', $zona) }}" class="whitespace-nowrap rounded bg-green-600 px-3 py-1 font-semibold text-white hover:bg-green-500">Agregar o editar puntos</a>
                                <a href="{{ route('admin.offer', $zona) }}" class="whitespace-nowrap rounded border border-gray-600 px-3 py-1 text-gray-200 hover:border-gray-400">Asignar guardia</a>
                                <a href="{{ route('admin.reportes.index', ['zona_id' => $zona->id]) }}" class="whitespace-nowrap rounded border border-gray-600 px-3 py-1 text-gray-200 hover:border-gray-400">Reporte</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-gray-400">Todavía no hay predios. Crea el primero abajo.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <form method="POST" action="{{ route('admin.predios.store') }}" class="space-y-3 rounded-lg bg-gray-800 p-4 text-sm">
            @csrf
            <h3 class="font-semibold text-white">Nuevo predio</h3>
            @if ($errors->any())
                <div class="rounded-md bg-red-800 p-3 text-white">{{ $errors->first() }}</div>
            @endif
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-gray-300">Nombre del predio
                    <input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Ej. Bodega Insurgentes"
                           class="mt-1 block w-full rounded-md border-gray-600 bg-gray-900 text-gray-100">
                </label>
                <label class="text-gray-300">Dueño (opcional)
                    <select name="user_id" class="mt-1 block w-full rounded-md border-gray-600 bg-gray-900 text-gray-100">
                        <option value="">Sin cuenta: el reporte se le manda por enlace</option>
                        @foreach ($duenos as $dueno)
                            <option value="{{ $dueno->id }}" @selected(old('user_id') == $dueno->id)>{{ $dueno->name }} · {{ $dueno->email }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <x-primary-button>Crear predio y poner puntos</x-primary-button>
        </form>
    </div>
</x-app-layout>
