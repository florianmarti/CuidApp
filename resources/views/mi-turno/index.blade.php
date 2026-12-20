<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Mi turno</h2>
    </x-slot>

    @push('scripts')
        @vite('resources/js/mi-turno.js')
    @endpush

    <div class="mx-auto max-w-xl space-y-4 px-4 py-6">
        <x-aviso-911 />

        @if ($errors->any())
            <div class="rounded-md bg-red-800 p-3 text-sm text-white">{{ $errors->first() }}</div>
        @endif

        @if ($faltantes !== [])
            <div class="rounded-md border border-yellow-600 bg-yellow-950 p-4 text-sm text-yellow-100">
                <p class="font-semibold">Todavía no puedes registrar rondines.</p>
                <p class="mt-1">Te falta:</p>
                <ul class="mt-1 list-disc ps-5">
                    @foreach ($faltantes as $faltante)
                        <li>{{ $faltante }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('profile.edit') }}" class="mt-3 inline-block font-semibold underline">Completar en mi perfil</a>
            </div>
        @elseif ($zonas->isEmpty())
            <div class="rounded-md bg-gray-800 p-4 text-sm text-gray-300">
                No tienes un contrato activo hoy. Cuando el administrador te asigne un predio, aquí verás sus puntos.
            </div>
        @else
            @php
                $puntosPorId = $zonas->flatMap(fn ($z) => $z['puntos'])->keyBy('id');
            @endphp
            <script type="application/json" id="datos-turno">@json(['puntos' => $puntosPorId, 'precisionMax' => $precisionMax])</script>

            <p id="estado-gps" data-tipo="espera" aria-live="polite"
               class="rounded-md bg-gray-800 p-3 text-sm text-gray-200 data-[tipo=ok]:bg-green-900 data-[tipo=aviso]:bg-yellow-900 data-[tipo=error]:bg-red-900">
                Buscando tu ubicación… Deja esta pantalla abierta.
            </p>

            @foreach ($zonas as $z)
                <section class="space-y-3">
                    <h3 class="text-lg font-semibold text-white">{{ $z['zona']->name }}
                        <span class="text-sm font-normal text-gray-400">· turno {{ $z['contrato']->tipoNormalizado() }}</span>
                    </h3>

                    @forelse ($z['puntos'] as $p)
                        <article data-punto-id="{{ $p['id'] }}" data-dentro="0"
                                 class="rounded-lg border border-gray-700 bg-gray-800 p-4 data-[dentro=1]:border-green-500">
                            <div class="flex items-baseline justify-between gap-2">
                                <h4 class="font-semibold text-white">{{ $p['nombre'] }}</h4>
                                <span data-distancia class="text-sm text-gray-300">Esperando GPS…</span>
                            </div>
                            <p data-ultimo class="mt-1 text-xs text-gray-400">
                                {{ $p['ultimo'] ? 'Último rondín: '.$p['ultimo'] : 'Sin rondines hoy' }} · cada {{ $p['frecuencia'] }} min
                            </p>

                            {{-- La ubicación solo se puede leer con JavaScript (mi-turno.js envía todo con fetch). --}}
                            <form method="POST" action="{{ $p['url'] }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                <input type="file" name="foto" accept="image/*" capture="environment" class="hidden">
                                <button type="button" data-registrar disabled
                                        class="w-full rounded-lg bg-green-600 px-4 py-4 text-lg font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-600">
                                    Registrar rondín
                                </button>
                                <p class="mt-1 text-center text-xs text-gray-400">Al tocarlo se abre la cámara: toma la foto del punto y listo.</p>
                            </form>
                            <p data-mensaje hidden class="mt-2 rounded p-2 text-sm data-[tipo=ok]:bg-green-900 data-[tipo=error]:bg-red-900"></p>
                        </article>
                    @empty
                        <p class="text-sm text-gray-400">Este predio todavía no tiene puntos de control. Avísale al administrador.</p>
                    @endforelse
                </section>
            @endforeach

            {{-- Va aparte y cerrado: no es un paso del rondín, solo se usa si pasó algo. --}}
            <details class="group rounded-lg border border-red-700 bg-gray-800 p-4" @if ($errors->has('foto') || $errors->has('tipo') || $errors->has('nota')) open @endif>
                <summary class="flex cursor-pointer list-none [&::-webkit-details-marker]:hidden items-center justify-between gap-2">
                    <span>
                        <span class="block text-lg font-semibold text-white">¿Pasó algo? Reportar incidente</span>
                        <span class="block text-sm text-gray-400">Solo si hay un problema. Para el rondín no hace falta llenar nada aquí.</span>
                    </span>
                    <span class="text-gray-400 group-open:rotate-180" aria-hidden="true">▾</span>
                </summary>
                <p class="mt-3 text-sm text-gray-400">Le llega aviso al administrador. Si alguien está en peligro, primero llama al 911.</p>

                <form id="form-incidente" method="POST" action="{{ route('mi-turno.incidentes.store') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    @if ($zonas->count() > 1)
                        <select name="zona_id" required class="w-full rounded-md border-gray-600 bg-gray-900 text-gray-100">
                            @foreach ($zonas as $z)
                                <option value="{{ $z['zona']->id }}">{{ $z['zona']->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="zona_id" value="{{ $zonas->first()['zona']->id }}">
                    @endif

                    <select name="tipo" required class="w-full rounded-md border-gray-600 bg-gray-900 text-gray-100">
                        @foreach ($tiposIncidente as $clave => $nombre)
                            <option value="{{ $clave }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <textarea name="nota" rows="3" maxlength="1000" placeholder="¿Qué pasó? (opcional)"
                              class="w-full rounded-md border-gray-600 bg-gray-900 text-gray-100"></textarea>
                    <label class="block text-sm text-gray-300">
                        Foto de lo que pasó (obligatoria para enviar el incidente)
                        <span class="block text-xs text-gray-400">Por ejemplo: el daño, la puerta abierta o el vehículo sospechoso. Es otra foto, distinta a la del rondín.</span>
                        <input type="file" name="foto" accept="image/*" capture="environment" required class="mt-1 block w-full text-sm text-gray-300">
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-3 font-semibold text-white">Enviar incidente</button>
                </form>
                <p id="mensaje-incidente" hidden class="mt-2 rounded p-2 text-sm data-[tipo=ok]:bg-green-900 data-[tipo=error]:bg-red-900"></p>
            </details>
        @endif
    </div>
</x-app-layout>
