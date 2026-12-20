<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Puntos de control · {{ $zona->name }}</h2>
    </x-slot>

    @push('scripts')
        @vite('resources/js/mapa-puntos.js')
    @endpush

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        @if ($errors->any())
            <div class="rounded-md bg-red-800 p-3 text-sm text-white">{{ $errors->first() }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <p id="ayuda-mapa" class="text-gray-300"><strong>Paso 1:</strong> toca el mapa donde está el punto. <strong>Paso 2:</strong> llena el formulario de abajo y toca Guardar punto.</p>
            <button type="button" id="centrar-en-mi" class="rounded bg-gray-700 px-3 py-1 text-gray-100">Centrar en mi ubicación</button>
        </div>

        <div id="mapa-puntos" class="h-[28rem] w-full rounded-lg border border-gray-700"></div>

        <p class="text-xs text-gray-400">
            Consejo: deja al menos 50 m entre puntos. El GPS de un celular en la ciudad se equivoca entre 5 y 30 m;
            si dos círculos se enciman, el guardia podría registrar el punto equivocado.
        </p>

        <form id="form-nuevo-punto" data-punto method="POST" action="{{ route('admin.puntos.store', $zona) }}"
              class="rounded-lg bg-gray-800 p-4">
            @csrf
            <h3 class="mb-2 font-semibold text-white">Agregar punto</h3>
            @include('admin.puntos._campos', ['punto' => null])
            <x-primary-button class="mt-3">Guardar punto</x-primary-button>
        </form>

        <h3 class="pt-2 font-semibold text-white">Puntos del predio ({{ $puntos->count() }})</h3>
        @forelse ($puntos as $punto)
            <div class="rounded-lg bg-gray-800 p-4 {{ $punto->activo ? '' : 'opacity-60' }}">
                <form data-punto data-activo="{{ $punto->activo ? '1' : '0' }}" method="POST" action="{{ route('admin.puntos.update', $punto) }}">
                    @csrf
                    @method('PATCH')
                    @include('admin.puntos._campos', ['punto' => $punto])
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" data-mover class="rounded bg-gray-700 px-3 py-1 text-sm text-gray-100">Mover en el mapa</button>
                        <x-secondary-button type="submit">Guardar cambios</x-secondary-button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.puntos.toggle', $punto) }}" class="mt-2">
                    @csrf
                    <button class="text-sm {{ $punto->activo ? 'text-red-400' : 'text-green-400' }} hover:underline">
                        {{ $punto->activo ? 'Desactivar punto' : 'Reactivar punto' }}
                    </button>
                </form>
            </div>
        @empty
            <p class="text-sm text-gray-400">Aún no hay puntos. Agrega el primero arriba.</p>
        @endforelse
    </div>
</x-app-layout>
