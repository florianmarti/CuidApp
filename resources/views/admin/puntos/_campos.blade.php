{{-- Campos comunes de un punto. $punto es null en el formulario de "nuevo";
     solo ese formulario recupera lo escrito si hubo un error (old). --}}
@php($p = $punto ?? null)
<div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
    <label class="col-span-2 text-xs text-gray-400">Nombre
        <input name="nombre" required maxlength="80" value="{{ $p ? $p->nombre : old('nombre') }}" placeholder="Ej. Portón norte"
               class="mt-1 block w-full rounded-md border-gray-600 bg-gray-900 text-sm text-gray-100">
    </label>
    <label class="text-xs text-gray-400">Radio (m)
        <input name="radio_metros" type="number" min="10" max="200" required value="{{ $p ? $p->radio_metros : old('radio_metros', config('cuidapp.rondines.radio_default_m')) }}"
               class="mt-1 block w-full rounded-md border-gray-600 bg-gray-900 text-sm text-gray-100">
    </label>
    <label class="text-xs text-gray-400">Cada (min)
        <input name="frecuencia_minutos" type="number" min="10" max="720" required value="{{ $p ? $p->frecuencia_minutos : old('frecuencia_minutos', 60) }}"
               class="mt-1 block w-full rounded-md border-gray-600 bg-gray-900 text-sm text-gray-100">
    </label>
    <label class="text-xs text-gray-400">Latitud
        <input name="latitud" required readonly value="{{ $p ? $p->latitud : old('latitud') }}" placeholder="Clic en el mapa"
               class="mt-1 block w-full rounded-md border-gray-700 bg-gray-950 text-sm text-gray-300">
    </label>
    <label class="text-xs text-gray-400">Longitud
        <input name="longitud" required readonly value="{{ $p ? $p->longitud : old('longitud') }}" placeholder="Clic en el mapa"
               class="mt-1 block w-full rounded-md border-gray-700 bg-gray-950 text-sm text-gray-300">
    </label>
</div>
<p data-aviso-separacion class="mt-1 text-xs text-yellow-400"></p>
