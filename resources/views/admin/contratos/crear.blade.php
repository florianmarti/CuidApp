<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Asignar guardia</h2>
    </x-slot>

    @php $campo = 'mt-1 block w-full rounded-md border-gray-600 bg-gray-700 text-gray-100'; @endphp

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="mb-4 rounded-md bg-red-700 p-3 text-white">{{ session('error') }}</div>
            @endif

            <div class="rounded-lg bg-gray-800 p-6 text-gray-100 shadow-sm">
                <p class="mb-5 text-sm text-gray-400">
                    El guardia recibe la oferta en su panel y queda asignado cuando la acepta. Un predio puede tener hasta dos guardias, los que se relevan.
                </p>

                <form method="POST" action="{{ route('admin.contratos.crear') }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="zona_id" value="Predio" class="text-gray-200" />
                        <select id="zona_id" name="zona_id" class="{{ $campo }}" required>
                            <option value="" disabled @selected(! old('zona_id', $zonaElegida))>Elige el predio</option>
                            @foreach ($predios as $predio)
                                <option value="{{ $predio->id }}" @selected((int) old('zona_id', $zonaElegida) === $predio->id) @disabled($predio->activos_count >= 2)>
                                    {{ $predio->name }}{{ $predio->user ? ' · '.$predio->user->name : '' }} ({{ $predio->activos_count >= 2 ? 'ya tiene sus dos guardias' : $predio->activos_count.' de 2 guardias' }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('zona_id')" class="mt-2 text-red-300" />
                    </div>

                    <div>
                        <x-input-label for="vigilador_id" value="Guardia" class="text-gray-200" />
                        @if ($vigiladores->isEmpty())
                            <p class="mt-1 text-yellow-300">No hay guardias disponibles. Un guardia aparece aquí cuando está activo, tiene un documento aprobado y no cuida otro predio.</p>
                        @else
                            <select id="vigilador_id" name="vigilador_id" class="{{ $campo }}" required>
                                <option value="" disabled @selected(! old('vigilador_id'))>Elige al guardia</option>
                                @foreach ($vigiladores as $vigilador)
                                    <option value="{{ $vigilador->id }}" @selected((int) old('vigilador_id') === $vigilador->id)>{{ $vigilador->name }}</option>
                                @endforeach
                            </select>
                        @endif
                        <x-input-error :messages="$errors->get('vigilador_id')" class="mt-2 text-red-300" />
                    </div>

                    <div>
                        <x-input-label for="type" value="Turno" class="text-gray-200" />
                        <select id="type" name="type" class="{{ $campo }}" required>
                            @foreach (\App\Models\Contrato::TIPOS as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('type', '24x24') === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2 text-red-300" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_date" value="Desde" class="text-gray-200" />
                            <input id="start_date" name="start_date" type="date" class="{{ $campo }}" value="{{ old('start_date', now()->format('Y-m-d')) }}" min="{{ now()->format('Y-m-d') }}" required>
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2 text-red-300" />
                        </div>
                        <div>
                            <x-input-label for="end_date" value="Hasta" class="text-gray-200" />
                            <input id="end_date" name="end_date" type="date" class="{{ $campo }}" value="{{ old('end_date') }}" min="{{ now()->addDay()->format('Y-m-d') }}" required>
                            <x-input-error :messages="$errors->get('end_date')" class="mt-2 text-red-300" />
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700" @disabled($vigiladores->isEmpty())>Enviar oferta al guardia</button>
                        <a href="{{ route('admin.contratos') }}" class="text-sm text-gray-300 underline">Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
