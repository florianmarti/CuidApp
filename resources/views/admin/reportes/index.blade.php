<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Reportes de vigilancia</h2>
    </x-slot>

    @push('scripts')
        @vite('resources/js/reporte-mapa.js')
    @endpush

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6">
        @if ($errors->any())
            <div class="rounded-md bg-red-800 p-3 text-sm text-white">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('admin.reportes.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg bg-gray-800 p-4 text-sm">
            <label class="text-gray-300">Predio
                <select name="zona_id" required class="mt-1 block rounded-md border-gray-600 bg-gray-900 text-gray-100">
                    <option value="">Elige un predio</option>
                    @foreach ($zonas as $z)
                        <option value="{{ $z->id }}" @selected($zona?->id === $z->id)>{{ $z->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-gray-300">Desde
                <input type="date" name="desde" value="{{ $desde }}" class="mt-1 block rounded-md border-gray-600 bg-gray-900 text-gray-100">
            </label>
            <label class="text-gray-300">Hasta
                <input type="date" name="hasta" value="{{ $hasta }}" class="mt-1 block rounded-md border-gray-600 bg-gray-900 text-gray-100">
            </label>
            <x-primary-button>Ver reporte</x-primary-button>
        </form>

        @if ($zona)
            <section class="space-y-3 rounded-lg bg-gray-800 p-4 text-sm">
                <h3 class="font-semibold text-white">Compartir con el dueño del predio</h3>
                <p class="text-gray-400">Crea un enlace que se abre sin cuenta y vence en {{ config('cuidapp.rondines.dias_enlace_reporte') }} días. Puedes anularlo cuando quieras.</p>
                <form method="POST" action="{{ route('admin.reportes.compartir') }}">
                    @csrf
                    <input type="hidden" name="zona_id" value="{{ $zona->id }}">
                    <input type="hidden" name="desde" value="{{ $desde }}">
                    <input type="hidden" name="hasta" value="{{ $hasta }}">
                    <x-secondary-button type="submit">Crear enlace para este periodo</x-secondary-button>
                </form>

                @if ($enlaces->isNotEmpty())
                    <ul class="divide-y divide-gray-700">
                        @foreach ($enlaces as $enlace)
                            @php
                                $url = $enlace->url();
                                $texto = "Reporte de vigilancia de {$zona->name} ({$enlace->desde->format('d/m')} al {$enlace->hasta->format('d/m')}): {$url}";
                            @endphp
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span class="text-gray-300">
                                    {{ $enlace->desde->format('d/m/Y') }} al {{ $enlace->hasta->format('d/m/Y') }}
                                    @if ($enlace->vigente())
                                        <span class="text-green-400">· vence {{ $enlace->expira_en->setTimezone(config('cuidapp.zona_horaria'))->format('d/m/Y') }}</span>
                                    @elseif ($enlace->revocado_en)
                                        <span class="text-red-400">· anulado</span>
                                    @else
                                        <span class="text-gray-500">· vencido</span>
                                    @endif
                                </span>
                                @if ($enlace->vigente())
                                    <span class="flex flex-wrap gap-3">
                                        <a href="{{ $url }}" target="_blank" rel="noopener" class="text-blue-400 hover:underline">Abrir</a>
                                        <a href="https://wa.me/?text={{ rawurlencode($texto) }}" target="_blank" rel="noopener" class="text-green-400 hover:underline">Mandar por WhatsApp</a>
                                        <form method="POST" action="{{ route('admin.reportes.revocar', $enlace) }}" onsubmit="return confirm('¿Anular este enlace? Quien lo tenga ya no podrá abrirlo.')">
                                            @csrf
                                            <button class="text-red-400 hover:underline">Anular</button>
                                        </form>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @include('reportes._contenido', ['reporte' => $reporte, 'urlFoto' => $urlFoto, 'urlPdf' => $urlPdf])
        @endif
    </div>
</x-app-layout>
