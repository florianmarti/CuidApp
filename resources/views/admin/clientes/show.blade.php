<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">{{ $cliente->nombre }}</h2>
    </x-slot>

    @php
        $campo = 'mt-1 block w-full rounded-md border-gray-600 bg-gray-700 text-gray-100';
        $mono = "font-family: 'IBM Plex Mono', ui-monospace, monospace";
        $vigentes = $cliente->contratosServicio->where('estado', '!=', 'terminado');
        $terminados = $cliente->contratosServicio->where('estado', 'terminado');
        $estadoGuardia = ['active' => 'Cuidando', 'offered' => 'Oferta sin aceptar', 'pending' => 'Solicitud del dueño'];
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-700 p-3 text-white">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-700 p-3 text-white">{{ session('error') }}</div>
            @endif

            {{-- Datos del cliente --}}
            <section class="rounded-lg bg-gray-800 p-5 text-gray-100">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        @if ($cliente->empresa)<p class="text-lg text-white">{{ $cliente->empresa }}</p>@endif
                        @if ($cliente->telefono)
                            <p><a href="{{ \App\Support\PhoneNumber::whatsappUrl($cliente->telefono) }}" target="_blank" rel="noopener" class="underline">WhatsApp {{ \App\Support\PhoneNumber::display($cliente->telefono) }}</a></p>
                        @endif
                        @if ($cliente->correo)<p><a href="mailto:{{ $cliente->correo }}" class="underline">{{ $cliente->correo }}</a></p>@endif
                        <p class="text-sm text-gray-400">
                            {{ $cliente->user ? 'Cuenta en CuidApp: '.$cliente->user->name : 'Sin cuenta en CuidApp: le compartes el reporte por enlace.' }}
                            @if ($cliente->solicitudDemo) · Llegó por la solicitud de demo del {{ $cliente->solicitudDemo->created_at->format('d/m/Y') }} @endif
                        </p>
                        @if ($cliente->notas)<p class="whitespace-pre-line text-sm text-gray-300">{{ $cliente->notas }}</p>@endif
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.clientes.edit', $cliente) }}" class="rounded border border-gray-500 px-3 py-1 text-sm hover:border-gray-300">Editar datos</a>
                        @if ($cliente->contratosServicio->isEmpty())
                            <form method="POST" action="{{ route('admin.clientes.destroy', $cliente) }}" onsubmit="return confirm('¿Borrar este cliente?')">
                                @csrf @method('DELETE')
                                <button class="rounded border border-red-500 px-3 py-1 text-sm text-red-300 hover:bg-red-900/40">Borrar</button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Contratos vigentes --}}
            @forelse ($vigentes as $contrato)
                <section class="rounded-lg bg-gray-800 p-5 text-gray-100">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-white">Contrato de servicio · {{ $contrato->modalidad }}</h3>
                            <p class="text-sm text-gray-300">
                                {{ \App\Models\ContratoServicio::ESTADOS[$contrato->estado] }} · desde el {{ $contrato->inicio->format('d/m/Y') }}{{ $contrato->fin ? ' hasta el '.$contrato->fin->format('d/m/Y') : ', sin fecha de fin' }}
                                · Cuota mensual <span style="{{ $mono }}">{{ $contrato->cuota_mensual !== null ? '$'.number_format((float) $contrato->cuota_mensual, 2) : 'sin dato' }}</span>
                            </p>
                            <p class="text-xs text-gray-400">La cuota es solo un dato: CuidApp todavía no cobra.</p>
                            @if ($contrato->notas)<p class="mt-1 whitespace-pre-line text-sm text-gray-300">{{ $contrato->notas }}</p>@endif
                        </div>
                        <a href="{{ route('admin.contratos-servicio.edit', $contrato) }}" class="rounded border border-gray-500 px-3 py-1 text-sm hover:border-gray-300">Editar contrato</a>
                    </div>

                    <h4 class="mt-5 mb-2 font-semibold text-white">Predios y guardias</h4>
                    <div class="space-y-3">
                        @foreach ($contrato->zonas as $zona)
                            @php
                                $deZona = $asignaciones->get($zona->id, collect());
                                $activos = $deZona->where('status', 'active')->count();
                                $faltan = max(0, $contrato->guardiasPorPredio() - $activos - $deZona->where('status', 'offered')->count());
                            @endphp
                            <div class="rounded-md border border-gray-700 p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-semibold">{{ $zona->name }} <span class="text-sm font-normal text-gray-400">· {{ $activos }} de {{ $contrato->guardiasPorPredio() }} guardias</span></p>
                                    <div class="flex flex-wrap gap-2 text-sm">
                                        @if ($faltan > 0 && $activos < 2)
                                            <a href="{{ route('admin.contratos.create', ['zona' => $zona->id]) }}" class="rounded-md bg-[#D71200] px-3 py-1 font-semibold text-white hover:bg-red-700">Asignar guardia</a>
                                        @endif
                                        <a href="{{ route('admin.reportes.index', ['zona_id' => $zona->id]) }}" class="rounded border border-gray-500 px-3 py-1 hover:border-gray-300">Reporte y enlace para el cliente</a>
                                    </div>
                                </div>
                                @if ($deZona->isEmpty())
                                    <p class="mt-1 text-sm text-yellow-300">Sin guardia asignado.</p>
                                @else
                                    <ul class="mt-1 text-sm text-gray-300">
                                        @foreach ($deZona as $asignacion)
                                            <li>{{ $asignacion->vigilador?->name ?? 'Sin guardia' }} · {{ $estadoGuardia[$asignacion->status] }} · {{ $asignacion->type }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <details class="mt-5 rounded-md border border-red-800 p-3">
                        <summary class="cursor-pointer font-semibold text-red-200">Terminar este contrato</summary>
                        <p class="mt-2 text-sm text-gray-400">Termina hoy. Los guardias de estos predios dejan de estar asignados (se cierran sus turnos y se les avisa) y se cancelan las ofertas pendientes. Si un predio sigue en otro contrato vigente, sus guardias siguen. El historial no se borra.</p>
                        <form method="POST" action="{{ route('admin.contratos-servicio.terminar', $contrato) }}" class="mt-3 space-y-3" onsubmit="return confirm('¿Terminar el contrato de {{ e($cliente->nombre) }} hoy?')">
                            @csrf
                            <textarea name="motivo_fin" rows="2" maxlength="500" class="{{ $campo }}" placeholder="Motivo (queda en el historial)" required>{{ old('motivo_fin') }}</textarea>
                            <x-input-error :messages="$errors->get('motivo_fin')" class="text-red-300" />
                            <button class="rounded-md border border-red-500 px-4 py-2 font-semibold text-red-200 hover:bg-red-900/40">Terminar contrato</button>
                        </form>
                    </details>
                </section>
            @empty
                <section class="rounded-lg bg-gray-800 p-5 text-gray-100">
                    <p class="mb-3 text-gray-300">Este cliente no tiene un contrato de servicio vigente.</p>
                    <a href="{{ route('admin.contratos-servicio.create', $cliente) }}" class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Agregar contrato de servicio</a>
                </section>
            @endforelse

            @if ($vigentes->isNotEmpty())
                <a href="{{ route('admin.contratos-servicio.create', $cliente) }}" class="inline-block text-sm text-gray-300 underline">Agregar otro contrato para otros predios</a>
            @endif

            @if ($terminados->isNotEmpty())
                <section class="rounded-lg bg-gray-800 p-5 text-gray-100">
                    <h3 class="mb-2 font-semibold text-white">Contratos terminados</h3>
                    <ul class="space-y-1 text-sm text-gray-300">
                        @foreach ($terminados as $contrato)
                            <li>{{ $contrato->modalidad }} · {{ $contrato->zonas->pluck('name')->join(', ') }} · del {{ $contrato->inicio->format('d/m/Y') }} al {{ $contrato->fin?->format('d/m/Y') }} · {{ $contrato->terminadoPor?->name ?? 'Administrador' }}: {{ $contrato->motivo_fin }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
