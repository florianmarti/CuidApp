<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Gestión de Vigiladores') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="bg-green-700 p-4 rounded-md text-white">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="bg-red-700 p-4 rounded-md text-white">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-3 gap-3">
                @foreach (['activo' => 'text-green-300', 'suspendido' => 'text-yellow-300', 'inactivo' => 'text-red-300'] as $estado => $color)
                    <div class="rounded-lg border border-gray-700 bg-gray-800 p-3">
                        <p class="text-xs text-gray-400">{{ \App\Models\User::ESTADOS_GUARDIA[$estado][0] }}</p>
                        <p class="text-2xl font-bold {{ $color }}">{{ $conteo[$estado] ?? 0 }}</p>
                    </div>
                @endforeach
            </div>

            <div class="rounded-lg bg-gray-800 p-4 text-sm text-gray-300">
                <p><strong class="text-white">Suspender</strong> es una pausa: el guardia no entra a la app ni registra rondines, y su contrato sigue sin turno. Lo reactivas cuando quieras.</p>
                <p class="mt-1"><strong class="text-white">Dar de baja</strong> es definitivo: no entra a la app y su contrato en el predio se termina, para que asignes a otro.</p>
            </div>

            <div class="overflow-x-auto">
            <table class="min-w-full bg-white dark:bg-gray-800 rounded-lg shadow-sm">
                <thead>
                    <tr class="text-left border-b dark:border-gray-700">
                        <th class="px-6 py-3">Nombre</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3">Predio hoy</th>
                        <th class="px-6 py-3">Expediente para rondines</th>
                        <th class="px-6 py-3">Rechazos</th>
                        <th class="px-6 py-3">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vigiladores as $vigilador)
                        <tr class="border-b dark:border-gray-700 {{ $vigilador->estaActivo() ? '' : 'opacity-80' }}">
                            <td class="px-6 py-4">{{ $vigilador->name }}</td>
                            <td class="px-6 py-4"><x-estado-guardia :guardia="$vigilador" /></td>
                            <td class="px-6 py-4 text-sm">
                                @php($suyos = $predios[$vigilador->id] ?? collect())
                                @forelse ($suyos as $contrato)
                                    <span class="block">{{ $contrato->zona?->name }}
                                        @unless ($vigilador->estaActivo())
                                            <span class="text-yellow-400">· sin rondines</span>
                                        @endunless
                                    </span>
                                @empty
                                    <span class="text-gray-500">Sin predio</span>
                                @endforelse
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @php($faltan = $vigilador->faltantesDelExpediente())
                                @if ($faltan === [])
                                    <span class="text-green-500">Completo</span>
                                @else
                                    <span class="text-yellow-500">Falta:</span> {{ implode(', ', $faltan) }}
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $vigilador->rejection_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($vigilador->is_inactive)
                                    <span class="text-sm text-gray-500">Sin acciones</span>
                                @else
                                    <form action="{{ route('admin.vigilador.toggle', $vigilador->id) }}" method="POST" class="inline">
                                        @csrf
                                        @if ($vigilador->is_suspended)
                                            <button type="submit" class="rounded-md bg-green-600 px-3 py-1 text-sm font-semibold text-white hover:bg-green-500">Reactivar</button>
                                        @else
                                            <button type="submit" class="rounded-md bg-yellow-600 px-3 py-1 text-sm font-semibold text-white hover:bg-yellow-500">Suspender</button>
                                        @endif
                                    </form>
                                    <form action="{{ route('admin.vigilador.inactivate', $vigilador->id) }}" method="POST" class="inline ml-3">
                                        @csrf
                                        <button type="submit" class="text-sm text-red-500 hover:underline" onclick="return confirm('¿Dar de baja definitiva a {{ e($vigilador->name) }}? Se termina su contrato en el predio.')">
                                            Dar de baja
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-gray-600 dark:text-gray-400 text-center">No hay vigiladores registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</x-app-layout>
