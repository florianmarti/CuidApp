<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">
            {{ $contrato->exists ? 'Editar contrato de servicio' : 'Nuevo contrato de servicio' }} · {{ $cliente->nombre }}
        </h2>
    </x-slot>

    @php($campo = 'mt-1 block w-full rounded-md border-gray-600 bg-gray-700 text-gray-100')
    @php($marcados = array_map('intval', (array) old('zonas', $elegidos)))

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-gray-800 p-6 text-gray-100 shadow-sm">
                <form method="POST" action="{{ $contrato->exists ? route('admin.contratos-servicio.update', $contrato) : route('admin.contratos-servicio.store', $cliente) }}" class="space-y-4">
                    @csrf
                    @if ($contrato->exists) @method('PATCH') @endif

                    <fieldset>
                        <legend class="text-sm font-medium text-gray-200">Predios que cubre</legend>
                        @if ($predios->isEmpty())
                            <p class="mt-1 text-yellow-300">No hay predios. Créalos primero en <a href="{{ route('admin.puntos.zonas') }}" class="underline">Predios y puntos</a>.</p>
                        @endif
                        <div class="mt-2 space-y-2">
                            @foreach ($predios as $predio)
                                @php($otro = $predio->contratosServicio->firstWhere(fn ($c) => $c->id !== $contrato->id))
                                <label class="flex items-start gap-2 {{ $otro ? 'opacity-50' : '' }}">
                                    <input type="checkbox" name="zonas[]" value="{{ $predio->id }}" class="mt-1 rounded border-gray-600 bg-gray-700" @checked(in_array($predio->id, $marcados, true)) @disabled($otro)>
                                    <span>{{ $predio->name }}@if ($predio->user) <span class="text-sm text-gray-400">· {{ $predio->user->name }}</span>@endif
                                        @if ($otro)<span class="block text-xs text-gray-400">Ya está en el contrato de {{ $otro->cliente?->nombre }}</span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-400">¿Falta el predio? Créalo en <a href="{{ route('admin.puntos.zonas') }}" class="underline">Predios y puntos</a> y vuelve.</p>
                        <x-input-error :messages="$errors->get('zonas')" class="mt-2 text-red-300" />
                    </fieldset>

                    <div>
                        <x-input-label for="modalidad" value="Modalidad" class="text-gray-200" />
                        <select id="modalidad" name="modalidad" class="{{ $campo }}" required>
                            @foreach (\App\Models\ContratoServicio::MODALIDADES as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('modalidad', $contrato->modalidad) === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="inicio" value="Inicio" class="text-gray-200" />
                            <input id="inicio" name="inicio" type="date" class="{{ $campo }}" value="{{ old('inicio', $contrato->inicio?->format('Y-m-d')) }}" required>
                            <x-input-error :messages="$errors->get('inicio')" class="mt-2 text-red-300" />
                        </div>
                        <div>
                            <x-input-label for="fin" value="Fin (opcional)" class="text-gray-200" />
                            <input id="fin" name="fin" type="date" class="{{ $campo }}" value="{{ old('fin', $contrato->fin?->format('Y-m-d')) }}">
                            <x-input-error :messages="$errors->get('fin')" class="mt-2 text-red-300" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="cuota_mensual" value="Cuota mensual en pesos (opcional)" class="text-gray-200" />
                            <input id="cuota_mensual" name="cuota_mensual" type="number" step="0.01" min="0" class="{{ $campo }}" value="{{ old('cuota_mensual', $contrato->cuota_mensual) }}">
                            <p class="mt-1 text-xs text-gray-400">Solo como dato. CuidApp todavía no cobra.</p>
                            <x-input-error :messages="$errors->get('cuota_mensual')" class="mt-2 text-red-300" />
                        </div>
                        @if ($contrato->exists)
                            <div>
                                <x-input-label for="estado" value="Estado" class="text-gray-200" />
                                <select id="estado" name="estado" class="{{ $campo }}">
                                    <option value="activo" @selected(old('estado', $contrato->estado) === 'activo')>Activo</option>
                                    <option value="pausado" @selected(old('estado', $contrato->estado) === 'pausado')>Pausado</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-400">Pausado no cambia a los guardias; es para que sepas que el servicio está detenido. Para terminarlo usa "Terminar contrato".</p>
                            </div>
                        @endif
                    </div>

                    <div>
                        <x-input-label for="notas" value="Notas" class="text-gray-200" />
                        <textarea id="notas" name="notas" rows="3" maxlength="2000" class="{{ $campo }}">{{ old('notas', $contrato->notas) }}</textarea>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Guardar contrato</button>
                        <a href="{{ route('admin.clientes.show', $cliente) }}" class="text-sm text-gray-300 underline">Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
