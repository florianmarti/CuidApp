<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Mi turno</h2>
    </x-slot>

    @push('scripts')
        @vite('resources/js/mi-turno.js')
    @endpush

    <div class="mx-auto max-w-xl space-y-4 px-4 py-6">
        <x-aviso-911 />

        @if (session('status'))
            <div class="rounded-md bg-green-800 p-3 text-sm text-white">{{ session('status') }}</div>
        @endif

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

                    @php
                        $tz = config('cuidapp.zona_horaria');
                        $hora = fn ($m) => $m?->copy()->setTimezone($tz)->format('H:i');
                        $diaHora = fn ($m) => $m?->copy()->setTimezone($tz)->format('d/m').' a las '.$m?->copy()->setTimezone($tz)->format('H:i');
                        $idsPuntos = collect($z['puntos'])->pluck('id')->implode(',');
                    @endphp

                    {{-- Turno: entrada, relevo y entrega con reporte. El guardia no puede cerrar su turno. --}}
                    @php
                        $relevo = $z['relevo'];
                        $soyEntrante = $relevo && (int) $relevo->entrante_id === (int) auth()->id();
                        $puedeSinReporte = $soyEntrante && $relevo->estado === 'esperando_reporte'
                            && $relevo->llegada_en->lte(now()->subMinutes($minutosSinReporte));
                    @endphp
                    <div data-turno class="rounded-lg border p-4 {{ $z['enZona'] ? 'border-green-600 bg-green-950' : 'border-gray-700 bg-gray-800' }}">
                        @if ($z['enZona'])
                            <p class="text-sm font-semibold uppercase tracking-wide text-green-300">En la zona</p>
                            <p class="mt-1 text-white">Desde las {{ $hora($z['abierto']->inicio_en) }}. Tu relevo es el {{ $diaHora($z['abierto']->relevo_programado_en) }}.</p>

                            @if (! $relevo)
                                <p class="mt-2 text-sm text-gray-300">No puedes cerrar tu turno: termina cuando tu relevo llegue, entregues tu reporte y lo acepte.</p>
                            @elseif ($relevo->estado === 'esperando_reporte')
                                <p class="mt-2 text-sm text-yellow-200">{{ $relevo->entrante?->name }} llegó para el relevo a las {{ $hora($relevo->llegada_en) }}. Llena tu reporte de entrega.</p>
                                @if ($relevo->nota_admin)
                                    <p class="mt-1 text-sm text-gray-300">El administrador pide otro reporte: {{ $relevo->nota_admin }}</p>
                                @endif
                                @include('mi-turno._reporte', [
                                    'url' => route('mi-turno.entregar'),
                                    'boton' => 'Entregar turno',
                                    'color' => 'bg-[#D71200]',
                                    'ayuda' => 'Sigues a cargo hasta que '.$relevo->entrante?->name.' acepte la entrega.',
                                ])
                            @elseif ($relevo->estado === 'esperando_aceptacion')
                                <p class="mt-2 text-sm text-gray-200">Entregaste tu reporte a las {{ $hora($relevo->entrega_en) }}. Espera a que {{ $relevo->entrante?->name }} lo acepte; sigues a cargo hasta entonces.</p>
                            @elseif ($relevo->estado === 'rechazado')
                                <p class="mt-2 text-sm text-red-200">{{ $relevo->entrante?->name }} no aceptó la entrega: {{ $relevo->rechazo_motivo }}. Sigues a cargo hasta que el administrador decida.</p>
                            @elseif ($relevo->estado === 'pide_autorizacion')
                                <p class="mt-2 text-sm text-yellow-200">{{ $relevo->entrante?->name }} pidió recibir sin tu reporte. Sigues a cargo hasta que el administrador decida.</p>
                            @endif

                        @elseif ($soyEntrante)
                            <p class="text-sm font-semibold uppercase tracking-wide text-yellow-300">Relevo en curso</p>
                            <p class="mt-1 text-white">Marcaste tu llegada a las {{ $hora($relevo->llegada_en) }}. {{ $z['abierto']->vigilador?->name }} sigue a cargo hasta que recibas el turno.</p>

                            @if ($relevo->estado === 'esperando_reporte')
                                <p class="mt-2 text-sm text-gray-300">Espera el reporte de entrega de {{ $z['abierto']->vigilador?->name }}.</p>
                                @if ($puedeSinReporte)
                                    <details class="mt-3 rounded-md border border-gray-600 p-3">
                                        <summary class="cursor-pointer font-semibold text-white">Recibir sin reporte</summary>
                                        <p class="mt-2 text-sm text-gray-300">Escribe cómo encuentras el predio. El turno pasa a ti cuando el administrador lo autorice.</p>
                                        @include('mi-turno._reporte', [
                                            'url' => route('mi-turno.sin-reporte'),
                                            'boton' => 'Pedir autorización',
                                            'color' => 'bg-[#004AAD]',
                                            'ayuda' => 'El administrador recibe el aviso.',
                                        ])
                                    </details>
                                @else
                                    <p class="mt-1 text-xs text-gray-400">Si en {{ $minutosSinReporte }} minutos no entrega, podrás recibir sin su reporte con autorización del administrador.</p>
                                @endif
                            @elseif ($relevo->estado === 'esperando_aceptacion')
                                <div class="mt-3 rounded-md bg-gray-900 p-3 text-sm">
                                    <p class="font-semibold {{ $relevo->reporte_con_novedades ? 'text-yellow-300' : 'text-green-300' }}">
                                        Reporte de entrega: {{ $relevo->reporte_con_novedades ? 'con novedades' : 'sin novedades' }}
                                    </p>
                                    @if ($relevo->reporte_texto)
                                        <p class="mt-1 whitespace-pre-line text-gray-200">{{ $relevo->reporte_texto }}</p>
                                    @endif
                                    @if ($relevo->reporte_foto_path)
                                        <a href="{{ route('relevos.foto', $relevo) }}" target="_blank" class="mt-2 inline-block font-semibold text-blue-300 underline">Ver la foto del reporte</a>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm text-gray-300">Revisa el predio. Si aceptas, desde ese momento lo que pase es tu responsabilidad.</p>
                                <button type="button" data-turno-accion data-url="{{ route('mi-turno.aceptar') }}" data-puntos="{{ $idsPuntos }}" data-texto="Acepto la entrega" disabled
                                        class="mt-3 w-full rounded-lg bg-green-600 px-4 py-4 text-lg font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-600">
                                    Acepto la entrega
                                </button>
                                <details class="mt-3 rounded-md border border-gray-600 p-3">
                                    <summary class="cursor-pointer font-semibold text-white">No acepto la entrega</summary>
                                    <form method="POST" action="{{ route('mi-turno.rechazar') }}" class="mt-2 space-y-2">
                                        @csrf
                                        <textarea name="motivo" required minlength="3" maxlength="1000" rows="3" placeholder="¿Por qué no la aceptas? Por ejemplo: la bodega está abierta y el reporte dice sin novedades."
                                                  class="w-full rounded-md border-gray-600 bg-gray-900 text-gray-100"></textarea>
                                        <button type="submit" class="w-full rounded-lg bg-[#D71200] px-4 py-3 font-semibold text-white">Enviar al administrador</button>
                                        <p class="text-xs text-gray-400">{{ $z['abierto']->vigilador?->name }} sigue a cargo hasta que el administrador decida.</p>
                                    </form>
                                </details>
                            @else
                                <p class="mt-2 text-sm text-yellow-200">Esperando la decisión del administrador.</p>
                            @endif

                        @elseif ($z['abierto'])
                            <p class="text-sm font-semibold uppercase tracking-wide text-gray-400">Relevo</p>
                            <p class="mt-1 text-white">{{ $z['abierto']->vigilador?->name }} está en la zona. El relevo es el {{ $diaHora($z['abierto']->relevo_programado_en) }}.</p>
                            @if ($relevo)
                                <p class="mt-2 text-sm text-gray-300">Otro guardia ya marcó su llegada para este relevo.</p>
                            @else
                                <button type="button" data-turno-accion data-url="{{ $z['urlLlegada'] }}" data-puntos="{{ $idsPuntos }}" data-texto="Llegué para el relevo" disabled
                                        class="mt-3 w-full rounded-lg bg-[#004AAD] px-4 py-4 text-lg font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-600">
                                    Llegué para el relevo
                                </button>
                                <p class="mt-1 text-center text-xs text-gray-400">Se activa cuando estás en un punto del predio. Si llegas tarde, la diferencia queda registrada.</p>
                            @endif
                        @else
                            <p class="text-sm font-semibold uppercase tracking-wide text-gray-400">Fuera de la zona</p>
                            <p class="mt-1 text-white">Nadie está en el predio ahora. Marca tu entrada estando en un punto.</p>
                            <button type="button" data-turno-accion data-url="{{ $z['urlLlegada'] }}" data-puntos="{{ $idsPuntos }}" data-texto="Marcar entrada" disabled
                                    class="mt-3 w-full rounded-lg bg-[#004AAD] px-4 py-4 text-lg font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-600">
                                Marcar entrada
                            </button>
                        @endif
                        <p data-mensaje hidden class="mt-2 rounded p-2 text-sm data-[tipo=ok]:bg-green-900 data-[tipo=error]:bg-red-900"></p>
                    </div>

                    @unless ($z['enZona'])
                        <p class="text-sm text-gray-400">Los rondines se activan cuando estás en la zona (después de tu entrada o del relevo).</p>
                    @endunless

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
                                <button type="button" data-registrar disabled data-bloqueado="{{ $z['enZona'] ? '0' : '1' }}"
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
