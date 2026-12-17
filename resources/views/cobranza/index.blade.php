@php use App\Support\Dinero; @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Cobranza · {{ $zona->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6 text-gray-100">
            <x-mensajes-flash />

            {{-- Resumen del mes --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-gray-800 rounded-lg p-4"><p class="text-sm text-gray-400">Cobrado en {{ $periodo }}</p><p class="text-xl font-semibold">{{ Dinero::formato($resumen['cobrado']) }}</p></div>
                <div class="bg-gray-800 rounded-lg p-4"><p class="text-sm text-gray-400">Por cobrar</p><p class="text-xl font-semibold">{{ Dinero::formato($resumen['pendiente']) }}</p></div>
                <div class="bg-gray-800 rounded-lg p-4"><p class="text-sm text-gray-400">Casas en mora</p><p class="text-xl font-semibold">{{ $resumen['en_mora'] }}</p></div>
                <div class="bg-gray-800 rounded-lg p-4"><p class="text-sm text-gray-400">Casas activas</p><p class="text-xl font-semibold">{{ $resumen['casas'] }}</p></div>
            </div>

            {{-- Plan --}}
            <div class="bg-gray-800 rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Plan mensual</h3>
                <form method="POST" action="{{ route('cobranza.plan', $zona) }}" class="grid md:grid-cols-4 gap-4 items-end">
                    @csrf
                    @method('PUT')
                    <div>
                        <x-input-label for="cuota" value="Cuota por casa (MXN)" class="text-gray-200" />
                        <x-text-input id="cuota" name="cuota" class="mt-1 w-full" placeholder="350.00"
                            value="{{ old('cuota', $plan ? number_format($plan->cuota_centavos / 100, 2, '.', '') : '') }}" required />
                    </div>
                    <div>
                        <x-input-label for="dia_limite_pago" value="Día límite de pago (1 a 28)" class="text-gray-200" />
                        <x-text-input id="dia_limite_pago" name="dia_limite_pago" type="number" min="1" max="28" class="mt-1 w-full"
                            value="{{ old('dia_limite_pago', $plan->dia_limite_pago ?? 10) }}" required />
                    </div>
                    <div>
                        <x-input-label for="dias_gracia" value="Días de gracia" class="text-gray-200" />
                        <x-text-input id="dias_gracia" name="dias_gracia" type="number" min="0" max="27" class="mt-1 w-full"
                            value="{{ old('dias_gracia', $plan->dias_gracia ?? 5) }}" required />
                    </div>
                    <div class="flex items-center gap-4">
                        <input type="hidden" name="activo" value="0">
                        <label class="flex items-center gap-2"><input type="checkbox" name="activo" value="1" @checked(old('activo', $plan->activo ?? true))> Activo</label>
                        <x-primary-button>Guardar plan</x-primary-button>
                    </div>
                </form>
                @if ($plan?->activo)
                    <form method="POST" action="{{ route('cobranza.generar', $zona) }}" class="mt-4">
                        @csrf
                        <x-secondary-button type="submit">Generar adeudos de este mes</x-secondary-button>
                        <span class="text-xs text-gray-400 ml-2">También se generan solos cada día a las 6:00. No se duplican.</span>
                    </form>
                @endif
            </div>

            {{-- Casas y adeudos --}}
            <div class="bg-gray-800 rounded-lg p-6">
                <div class="flex flex-wrap justify-between items-center gap-4 mb-4">
                    <h3 class="text-lg font-semibold">Casas y adeudos de {{ $periodo }}</h3>
                    <form method="GET" class="flex gap-2 items-center">
                        <input type="month" name="periodo" value="{{ $periodo }}" class="bg-gray-700 border-gray-600 rounded-md text-gray-100">
                        <x-secondary-button type="submit">Ver</x-secondary-button>
                    </form>
                </div>

                <div class="space-y-4">
                    @forelse ($casas as $casa)
                        @php $cargo = $casa->cargos->first(); @endphp
                        <div class="border border-gray-700 rounded-md p-4">
                            <div class="flex flex-wrap justify-between gap-2">
                                <div>
                                    <p class="font-semibold">{{ $casa->direccion() }} @unless($casa->activa)<span class="text-xs text-gray-400">(inactiva)</span>@endunless</p>
                                    <p class="text-sm text-gray-400">
                                        @forelse ($casa->vecinos as $vecino)
                                            {{ $vecino->name }}@if ($vecino->pivot->es_titular) (titular)@endif{{ $loop->last ? '' : ', ' }}
                                        @empty
                                            Sin vecinos vinculados
                                        @endforelse
                                    </p>
                                </div>
                                <div class="text-right">
                                    @if ($cargo)
                                        <p>{{ Dinero::formato($cargo->monto_centavos) }} · <span class="font-semibold">{{ $cargo->estadoVisible() }}</span></p>
                                        @if ($cargo->pagos->isNotEmpty())
                                            <ul class="text-xs text-gray-400">
                                                @foreach ($cargo->pagos as $pago)
                                                    <li>
                                                        {{ Dinero::formato($pago->monto_centavos) }} · {{ $pago->metodoVisible() }} · {{ $pago->pagado_el->format('d/m/Y') }}
                                                        @if ($pago->comprobante_path)
                                                            · <a class="text-blue-300" href="{{ route('pagos.comprobante', $pago) }}" target="_blank" rel="noopener">comprobante</a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    @else
                                        <p class="text-sm text-gray-400">Sin adeudo este mes</p>
                                    @endif
                                </div>
                            </div>

                            <details class="mt-2 text-sm">
                                <summary class="cursor-pointer text-blue-300">Acciones</summary>
                                <div class="grid md:grid-cols-2 gap-6 mt-3">
                                    <form method="POST" action="{{ route('cobranza.casas.vecinos', [$zona, $casa]) }}" class="space-y-2">
                                        @csrf
                                        <p class="font-semibold">Vincular vecino</p>
                                        <x-text-input name="email" type="email" placeholder="correo@ejemplo.com" class="w-full" required />
                                        <label class="flex items-center gap-2"><input type="checkbox" name="es_titular" value="1"> Es titular de la casa</label>
                                        <x-secondary-button type="submit">Vincular</x-secondary-button>
                                    </form>

                                    @if ($cargo && $cargo->estaPendiente())
                                        <form method="POST" action="{{ route('cobranza.pagos.store', [$zona, $cargo]) }}" enctype="multipart/form-data" class="space-y-2">
                                            @csrf
                                            <p class="font-semibold">Registrar pago en efectivo o transferencia</p>
                                            <x-text-input name="monto" placeholder="Monto" value="{{ number_format($cargo->restanteCentavos() / 100, 2, '.', '') }}" class="w-full" required />
                                            <select name="metodo" class="w-full bg-gray-700 border-gray-600 rounded-md text-gray-100">
                                                <option value="efectivo">Efectivo</option>
                                                <option value="transferencia">Transferencia directa</option>
                                            </select>
                                            <input type="date" name="pagado_el" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="w-full bg-gray-700 border-gray-600 rounded-md text-gray-100" required>
                                            <x-text-input name="referencia" placeholder="Referencia o folio (opcional)" class="w-full" />
                                            <label class="block">Comprobante (foto o PDF, opcional)
                                                <input type="file" name="comprobante" accept=".jpg,.jpeg,.png,.pdf" class="block mt-1">
                                            </label>
                                            <x-primary-button>Registrar pago</x-primary-button>
                                        </form>
                                        @if ($cargo->pagos->isEmpty())
                                            <form method="POST" action="{{ route('cobranza.cargos.cancelar', [$zona, $cargo]) }}" onsubmit="return confirm('¿Cancelar este adeudo?');">
                                                @csrf
                                                <x-danger-button>Cancelar adeudo</x-danger-button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </details>
                        </div>
                    @empty
                        <p class="text-gray-400">Todavía no hay casas registradas.</p>
                    @endforelse
                </div>
            </div>

            {{-- Agregar casa --}}
            <div class="bg-gray-800 rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Agregar casa</h3>
                <form method="POST" action="{{ route('cobranza.casas.store', $zona) }}" class="grid md:grid-cols-5 gap-4 items-end">
                    @csrf
                    <x-text-input name="calle" placeholder="Calle" value="{{ old('calle') }}" required />
                    <x-text-input name="numero" placeholder="Número" value="{{ old('numero') }}" required />
                    <x-text-input name="interior" placeholder="Interior (opcional)" value="{{ old('interior') }}" />
                    <x-text-input name="referencia" placeholder="Referencia (opcional)" value="{{ old('referencia') }}" />
                    <x-primary-button>Agregar</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
