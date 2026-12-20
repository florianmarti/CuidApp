{{-- Reporte de entrega: lo llena el que sale (o el que entra si recibe sin reporte). Se envía con la ubicación (mi-turno.js). --}}
<form data-turno-form class="mt-3 space-y-3" enctype="multipart/form-data">
    <fieldset class="space-y-2">
        <legend class="text-sm font-semibold text-white">¿Cómo está el predio?</legend>
        <label class="flex items-center gap-2 text-gray-200">
            <input type="radio" name="con_novedades" value="0" checked class="border-gray-600 bg-gray-900"> Sin novedades
        </label>
        <label class="flex items-center gap-2 text-gray-200">
            <input type="radio" name="con_novedades" value="1" class="border-gray-600 bg-gray-900"> Con novedades
        </label>
    </fieldset>
    <textarea name="texto" rows="3" maxlength="2000" placeholder="Qué encontraste (obligatorio si hay novedades). Por ejemplo: foco de la bodega fundido."
              class="w-full rounded-md border-gray-600 bg-gray-900 text-gray-100"></textarea>
    <label class="block text-sm text-gray-300">
        Foto (opcional)
        <input type="file" name="foto" accept="image/*" capture="environment" class="mt-1 block w-full text-sm text-gray-300">
    </label>
    <button type="button" data-turno-accion data-url="{{ $url }}" data-puntos="{{ $idsPuntos }}" data-texto="{{ $boton }}" disabled
            class="w-full rounded-lg {{ $color }} px-4 py-4 text-lg font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-600">
        {{ $boton }}
    </button>
    <p class="text-center text-xs text-gray-400">Se activa cuando estás en un punto del predio. {{ $ayuda }}</p>
</form>
