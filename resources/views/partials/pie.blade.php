{{--
    Pie común de CuidApp, igual al de los otros productos de Mostrodev.
    Se usa en la portada y en las pantallas de acceso. Sus estilos (.cu-pie)
    están en landing.css y en app.css, porque la portada no carga Tailwind.
--}}
@php
    $whatsapp = config('cuidapp.whatsapp_ventas');
    // Los dos enlaces de Mostrodev dicen de dónde viene el visitante:
    // la web lo ve por las UTM y el WhatsApp llega con el mensaje escrito.
    $mostrodev = 'https://www.mostrodev.com/?utm_source=cuidapp&utm_medium=footer';
    $sistemaAsi = $whatsapp
        ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Hola, vengo de CuidApp y quiero un sistema así para mi negocio')
        : $mostrodev;
    $legalListo = \App\Support\Legal::listo();
    $enlaces = array_filter([
        $legalListo ? ['Aviso de Privacidad', route('legal.privacidad'), false] : null,
        $legalListo ? ['Términos y Condiciones', route('legal.terminos'), false] : null,
        $whatsapp ? ['Soporte', 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Hola, necesito ayuda con CuidApp.'), true] : null,
    ]);
@endphp
<footer class="cu-pie {{ $clase ?? '' }}">
    <p>
        © {{ now()->year }} CuidApp. Todos los derechos reservados.
        <span class="cu-pie-sep" aria-hidden="true">|</span>
        <span class="cu-pie-autor">Producto desarrollado por
            <a href="{{ $mostrodev }}" class="cu-pie-marca" target="_blank" rel="noopener">Mostrodev</a>
            · <a href="{{ $sistemaAsi }}" class="cu-pie-oferta" target="_blank" rel="noopener">¿Necesitas un sistema así? →</a>
        </span>
    </p>
    @if ($enlaces)
        <nav class="cu-pie-enlaces" aria-label="Enlaces legales y soporte">
            @foreach ($enlaces as [$texto, $url, $externo])
                @if (! $loop->first)<span aria-hidden="true">·</span>@endif
                <a href="{{ $url }}" @if ($externo) target="_blank" rel="noopener" @endif>{{ $texto }}</a>
            @endforeach
        </nav>
    @endif
</footer>
