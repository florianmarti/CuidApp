{{-- Tarjeta "Turnos ahora" del admin: quién está en cada predio y cómo va el relevo. --}}
<section class="mb-6 overflow-hidden rounded-lg border border-gray-700 bg-gray-800 shadow-sm">
    <div class="p-6 text-gray-100">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold">Turnos ahora</h3>
            <a href="{{ route('admin.relevos') }}" class="text-sm font-semibold text-blue-300 hover:text-blue-200">Ver relevos y balance del mes</a>
        </div>
        <div id="turnos-ahora" data-url="{{ route('admin.turnos.ahora') }}">
            @include('admin.turnos._filas')
        </div>
    </div>
</section>
<script>
    // Vuelve a pedir las filas cada minuto. No refresca si el admin está
    // escribiendo un motivo para cerrar un turno.
    (() => {
        const caja = document.getElementById('turnos-ahora');
        if (!caja || caja.dataset.activo) return;
        caja.dataset.activo = '1';
        setInterval(async () => {
            if (caja.querySelector('details[open]') || caja.contains(document.activeElement) || [...caja.querySelectorAll('input')].some((i) => i.value)) return;
            try {
                const r = await fetch(caja.dataset.url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
                if (r.ok) caja.innerHTML = await r.text();
            } catch {}
        }, 60000);
    })();
</script>
