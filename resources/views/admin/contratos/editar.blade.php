<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">
            {{ $contrato->status === 'active' ? 'Editar o terminar asignación' : 'Editar oferta' }}
        </h2>
    </x-slot>

    @php
        $campo = 'mt-1 block w-full rounded-md border-gray-600 bg-gray-700 text-gray-100';
        $activo = $contrato->status === 'active';
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-2xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="rounded-md bg-red-700 p-3 text-white">{{ session('error') }}</div>
            @endif

            <div class="rounded-lg bg-gray-800 p-6 text-gray-100 shadow-sm">
                <p class="text-lg font-semibold text-white">{{ $contrato->vigilador?->name ?? 'Sin guardia' }} en {{ $contrato->zona?->name }}</p>
                <p class="mb-5 text-sm text-gray-400">
                    {{ $activo ? 'Asignado desde el '.$contrato->start_date?->format('d/m/Y').'.' : 'Esperando que el guardia acepte.' }}
                    @if ($activo) Al guardar se avisa al guardia y al dueño. @endif
                </p>

                <form method="POST" action="{{ route('admin.contratos.update', $contrato) }}" class="space-y-4">
                    @csrf @method('PATCH')

                    <div>
                        <x-input-label for="type" value="Turno" class="text-gray-200" />
                        <select id="type" name="type" class="{{ $campo }}" required>
                            @foreach (\App\Models\Contrato::TIPOS as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('type', $contrato->type) === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @if ($activo && $turnoAbierto)
                            <p class="mt-1 text-xs text-gray-400">Si cambias el turno, aplica desde el siguiente relevo. El turno que está corriendo sigue igual.</p>
                        @endif
                        <x-input-error :messages="$errors->get('type')" class="mt-2 text-red-300" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_date" value="Desde" class="text-gray-200" />
                            @if ($activo)
                                <p class="mt-2 text-gray-200">{{ $contrato->start_date?->format('d/m/Y') }}</p>
                            @else
                                <input id="start_date" name="start_date" type="date" class="{{ $campo }}" value="{{ old('start_date', $contrato->start_date?->format('Y-m-d')) }}" min="{{ now()->format('Y-m-d') }}" required>
                            @endif
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2 text-red-300" />
                        </div>
                        <div>
                            <x-input-label for="end_date" value="Hasta" class="text-gray-200" />
                            <input id="end_date" name="end_date" type="date" class="{{ $campo }}" value="{{ old('end_date', $contrato->end_date?->format('Y-m-d')) }}" min="{{ now()->format('Y-m-d') }}" required>
                            <x-input-error :messages="$errors->get('end_date')" class="mt-2 text-red-300" />
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Guardar cambios</button>
                        <a href="{{ route('admin.contratos') }}" class="text-sm text-gray-300 underline">Volver</a>
                    </div>
                </form>
            </div>

            @if ($activo)
                <div class="rounded-lg border border-red-800 bg-gray-800 p-6 text-gray-100 shadow-sm">
                    <h3 class="text-lg font-semibold text-white">Terminar hoy</h3>
                    <p class="mb-4 text-sm text-gray-400">
                        El guardia deja de cuidar este predio desde ahora.
                        @if ($turnoAbierto) Su turno abierto se cierra. @endif
                        Se avisa al guardia y al dueño. Sus rondines y relevos quedan en el historial.
                    </p>
                    <form method="POST" action="{{ route('admin.contratos.terminar', $contrato) }}" class="space-y-3" onsubmit="return confirm('¿Terminar la asignación de {{ e($contrato->vigilador?->name) }} hoy?')">
                        @csrf
                        <div>
                            <x-input-label for="motivo_fin" value="Motivo (queda en el historial)" class="text-gray-200" />
                            <textarea id="motivo_fin" name="motivo_fin" rows="3" maxlength="500" class="{{ $campo }}" required>{{ old('motivo_fin') }}</textarea>
                            <x-input-error :messages="$errors->get('motivo_fin')" class="mt-2 text-red-300" />
                        </div>
                        <button class="rounded-md border border-red-500 px-4 py-2 font-semibold text-red-200 hover:bg-red-900/40">Terminar asignación</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
