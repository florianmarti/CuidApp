{{--
    Portada pública de CuidApp.
    Público: empresas de seguridad (principal) y dueños de predios.
    Acción principal: "Solicitar demo" (formulario al final, se guarda en
    solicitudes_demo) y, como alternativa, WhatsApp de ventas.

    Reglas de los textos:
    - Nada de testimonios, logos de clientes ni cifras inventadas. Los números
      que aparecen son de la maqueta y dicen "Ejemplo".
    - No prometer lo que el servicio no garantiza (ni tiempos de respuesta,
      ni que el GPS sea infalible). CuidApp no reemplaza al 911.
    - El movimiento lo da resources/js/landing.js. Sin JS, todo se ve igual
      pero quieto; con "reducir movimiento" activado, también.
--}}
@php
    use App\Models\SolicitudDemo;

    $whatsapp = config('cuidapp.whatsapp_ventas');
    $whatsappUrl = $whatsapp
        ? 'https://wa.me/'.preg_replace('/\D/', '', $whatsapp).'?text='.rawurlencode('Hola, quiero conocer CuidApp para mi empresa de seguridad.')
        : null;
    $errores = $errors->getBag('demo');
    $demoEnviada = session('demo_enviada');
@endphp
<!DOCTYPE html>
<html lang="es-MX" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CuidApp · Que tu cliente vea cada rondín</title>
    <meta name="description" content="Rondines con foto, hora y ubicación desde el celular del guardia, incidentes con evidencia y un reporte semanal para el dueño del predio por WhatsApp y PDF.">
    <meta name="theme-color" content="#020617">
    <meta property="og:title" content="CuidApp · Que tu cliente vea cada rondín">
    <meta property="og:description" content="Rondines verificables con foto, hora y ubicación, y reporte semanal para el dueño del predio.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    {{-- Avisa al CSS que hay JS, para esconder lo que aparece al hacer scroll. Sin JS, todo queda visible. --}}
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-slate-900">Saltar al contenido</a>

    {{-- ===== Encabezado ===== --}}
    <header class="sticky top-0 z-40 border-b border-white/5 bg-slate-950/80 backdrop-blur" data-header>
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="CuidApp, inicio">
                <img src="{{ asset('images/cuidapp-logo-dark.svg') }}" alt="CuidApp" class="h-9 w-auto" width="135" height="32">
            </a>
            <nav class="hidden items-center gap-6 text-sm text-slate-300 md:flex" aria-label="Secciones">
                <a href="#como-funciona" class="hover:text-white">Cómo funciona</a>
                <a href="#reporte" class="hover:text-white">El reporte</a>
                <a href="#beneficios" class="hover:text-white">Beneficios</a>
                <a href="#preguntas" class="hover:text-white">Preguntas</a>
            </nav>
            <div class="flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ url('/dashboard') }}" class="rounded-lg px-3 py-2 font-semibold text-slate-200 hover:text-white">Mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-semibold text-slate-200 hover:text-white">Entrar</a>
                @endauth
                <a href="#demo" class="btn-primario hidden rounded-lg px-4 py-2 font-semibold sm:inline-block">Solicitar demo</a>
            </div>
        </div>
    </header>

    <main id="contenido">
        {{-- ===== Hero ===== --}}
        <section class="hero relative overflow-hidden">
            <div class="hero-fondo" aria-hidden="true"></div>
            <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 pb-16 pt-12 sm:px-6 lg:grid-cols-2 lg:pb-24 lg:pt-20">
                <div>
                    <p class="reveal inline-flex items-center gap-2 rounded-full border border-blue-400/30 bg-blue-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-blue-200">
                        <span class="punto-vivo" aria-hidden="true"></span>
                        Para empresas de seguridad y dueños de predios
                    </p>
                    <h1 class="reveal mt-5 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl" style="--retraso: 80ms">
                        Que tu cliente <span class="texto-degradado">vea cada rondín</span>, no que tenga que creerlo.
                    </h1>
                    <p class="reveal mt-5 max-w-xl text-lg text-slate-300" style="--retraso: 160ms">
                        El guardia marca cada punto desde su celular con foto, hora y ubicación.
                        El dueño del predio recibe cada semana un reporte que abre por WhatsApp o descarga en PDF.
                    </p>
                    <div class="reveal mt-8 flex flex-col gap-3 sm:flex-row" style="--retraso: 240ms">
                        <a href="#demo" class="btn-primario rounded-xl px-6 py-3.5 text-center text-base font-semibold">Solicitar demo</a>
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-whatsapp inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3.5 text-base font-semibold" data-whatsapp>
                                @include('partials.icono-whatsapp')
                                Escríbenos por WhatsApp
                            </a>
                        @endif
                    </div>
                    <ul class="reveal mt-8 grid gap-2 text-sm text-slate-300 sm:grid-cols-2" style="--retraso: 320ms">
                        <li class="flex items-center gap-2">@include('partials.icono-check') Sin lectores ni etiquetas: usa el celular</li>
                        <li class="flex items-center gap-2">@include('partials.icono-check') La hora la pone el servidor</li>
                        <li class="flex items-center gap-2">@include('partials.icono-check') Foto tomada en el momento</li>
                        <li class="flex items-center gap-2">@include('partials.icono-check') Reporte listo para WhatsApp y PDF</li>
                    </ul>
                </div>

                {{-- Rondín animado: el guardia recorre el predio y cada punto se confirma. --}}
                <figure class="reveal relative" style="--retraso: 200ms">
                    <div class="mapa-tarjeta rounded-2xl border border-white/10 bg-slate-900/70 p-4 shadow-2xl shadow-blue-950/50 backdrop-blur sm:p-5">
                        <div class="mb-3 flex items-center justify-between text-xs">
                            <span class="inline-flex items-center gap-2 font-semibold text-slate-200"><span class="punto-rec" aria-hidden="true"></span> Rondín en curso</span>
                            <span class="rounded bg-purple-500/15 px-2 py-0.5 font-semibold text-purple-200">Ejemplo animado</span>
                        </div>
                        <svg viewBox="0 0 400 300" class="h-auto w-full" role="img" aria-labelledby="mapa-titulo" data-rondin>
                            <title id="mapa-titulo">Ejemplo: un guardia recorre cuatro puntos de control de un predio y cada punto se marca como revisado.</title>
                            <defs>
                                <pattern id="cuadricula" width="20" height="20" patternUnits="userSpaceOnUse">
                                    <path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(148,163,184,.08)" stroke-width="1"/>
                                </pattern>
                                <radialGradient id="brillo" cx="50%" cy="50%" r="50%">
                                    <stop offset="0%" stop-color="#60a5fa" stop-opacity=".9"/>
                                    <stop offset="100%" stop-color="#60a5fa" stop-opacity="0"/>
                                </radialGradient>
                            </defs>
                            <rect width="400" height="300" fill="url(#cuadricula)"/>
                            {{-- Predio y construcción --}}
                            <rect x="40" y="30" width="320" height="240" rx="14" fill="rgba(30,58,138,.18)" stroke="rgba(96,165,250,.45)" stroke-dasharray="6 6"/>
                            <rect x="150" y="105" width="100" height="90" rx="6" fill="rgba(148,163,184,.12)" stroke="rgba(148,163,184,.25)"/>
                            <text x="200" y="155" text-anchor="middle" fill="rgba(203,213,225,.6)" font-size="11">Nave</text>
                            {{-- Recorrido --}}
                            <path data-ruta d="M 80 240 L 80 70 L 320 70 L 320 240 L 80 240" fill="none" stroke="rgba(96,165,250,.25)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path data-ruta-hecha d="M 80 240 L 80 70 L 320 70 L 320 240 L 80 240" fill="none" stroke="#3b82f6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="ruta-hecha"/>
                            {{-- Puntos de control: data-en = fracción del recorrido (820 px en total) donde está el punto --}}
                            @foreach ([['Acceso', 80, 240, 0.0], ['Bodega', 80, 70, 0.207], ['Patio', 320, 70, 0.5], ['Estacionamiento', 320, 240, 0.707]] as [$nombre, $x, $y, $en])
                                <g class="punto-control" data-punto data-en="{{ $en }}">
                                    <circle cx="{{ $x }}" cy="{{ $y }}" r="22" class="punto-radio"/>
                                    <circle cx="{{ $x }}" cy="{{ $y }}" r="9" class="punto-centro"/>
                                    <path d="M {{ $x - 4 }} {{ $y }} l 3 3 l 5 -6" class="punto-palomita" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <text x="{{ $x }}" y="{{ $y < 150 ? $y - 30 : $y + 38 }}" text-anchor="middle" class="punto-nombre" font-size="12">{{ $nombre }}</text>
                                </g>
                            @endforeach
                            {{-- Guardia --}}
                            <g data-guardia transform="translate(80 240)">
                                <circle r="20" fill="url(#brillo)" class="guardia-halo"/>
                                <circle r="7" fill="#f8fafc" stroke="#2563eb" stroke-width="3"/>
                            </g>
                        </svg>
                        <ol class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4" aria-label="Bitácora del ejemplo">
                            @foreach (['Acceso' => '21:00', 'Bodega' => '21:12', 'Patio' => '21:24', 'Estacionamiento' => '21:36'] as $nombre => $hora)
                                <li class="bitacora-item rounded-lg border border-white/5 bg-slate-800/60 px-2 py-1.5" data-bitacora="{{ $loop->index }}">
                                    <span class="block font-semibold text-slate-200">{{ $nombre }}</span>
                                    <span class="bitacora-estado text-slate-400">✓ {{ $hora }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <figcaption class="sr-only">Animación de ejemplo con datos ficticios.</figcaption>
                </figure>
            </div>
        </section>

        {{-- ===== El problema ===== --}}
        <section class="border-y border-white/5 bg-slate-900/40">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <h2 class="reveal text-center text-2xl font-bold text-white sm:text-3xl">¿Cómo demuestras hoy que el guardia sí pasó?</h2>
                <div class="mt-8 grid gap-4 md:grid-cols-3">
                    @foreach ([
                        ['Bitácora en papel', 'Se llena al final del turno, cualquiera puede escribirla y nadie la lee.'],
                        ['Fotos sueltas por WhatsApp', 'Sin hora confiable, sin ubicación y perdidas entre cientos de mensajes.'],
                        ['“Confía en nosotros”', 'Cuando algo pasa, es tu palabra contra la del cliente.'],
                    ] as [$titulo, $texto])
                        <article class="reveal rounded-xl border border-red-400/15 bg-red-500/5 p-5" style="--retraso: {{ $loop->index * 90 }}ms">
                            <p class="flex items-center gap-2 font-semibold text-red-200"><span aria-hidden="true">✕</span> {{ $titulo }}</p>
                            <p class="mt-2 text-sm text-slate-300">{{ $texto }}</p>
                        </article>
                    @endforeach
                </div>
                <p class="reveal mt-8 text-center text-lg text-slate-200">Con CuidApp, cada rondín deja <strong class="text-white">evidencia que tu cliente puede revisar</strong>.</p>
            </div>
        </section>

        {{-- ===== Cómo funciona ===== --}}
        <section id="como-funciona" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <p class="reveal text-sm font-semibold uppercase tracking-wide text-blue-300">Cómo funciona</p>
                <h2 class="reveal mt-2 max-w-2xl text-3xl font-bold text-white sm:text-4xl">Tres pasos, sin equipos extra.</h2>
                <ol class="pasos mt-12 grid gap-8 md:grid-cols-3">
                    @foreach ([
                        ['Marcas los puntos en el mapa', 'Accesos, bodegas, estacionamientos. Cada punto tiene un radio y cada cuánto debe pasar el guardia.'],
                        ['El guardia hace su rondín', 'El botón se activa solo cuando está cerca del punto. La foto se toma en el momento y lleva estampados guardia, hora y coordenadas.'],
                        ['Tu cliente recibe su reporte', 'Cada semana: cumplimiento por punto, huecos sin revisión e incidentes. Por WhatsApp o en PDF con el nombre de tu empresa.'],
                    ] as [$titulo, $texto])
                        <li class="reveal paso relative rounded-2xl border border-white/10 bg-slate-900/60 p-6" style="--retraso: {{ $loop->index * 120 }}ms">
                            <span class="paso-numero" aria-hidden="true">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 text-lg font-semibold text-white"><span class="sr-only">Paso {{ $loop->iteration }}: </span>{{ $titulo }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-300">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ===== Prueba visual: foto estampada + reporte ===== --}}
        <section id="reporte" class="scroll-mt-20 border-y border-white/5 bg-gradient-to-b from-slate-900/60 to-slate-950">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <p class="reveal text-sm font-semibold uppercase tracking-wide text-blue-300">La evidencia</p>
                    <h2 class="reveal mt-2 text-3xl font-bold text-white sm:text-4xl">Lo que ve el dueño del predio.</h2>
                    <p class="reveal mt-4 text-slate-300">Cada rondín queda con su foto estampada. Cada semana, un reporte que se entiende en un minuto: qué se revisó, qué faltó y qué pasó.</p>
                    <ul class="reveal mt-6 space-y-3 text-sm text-slate-200">
                        <li class="flex gap-2">@include('partials.icono-check') Enlace para mandar por WhatsApp, sin crear cuenta</li>
                        <li class="flex gap-2">@include('partials.icono-check') PDF para archivar o presentar</li>
                        <li class="flex gap-2">@include('partials.icono-check') Mapa con los puntos y los incidentes</li>
                        <li class="flex gap-2">@include('partials.icono-check') Huecos: los lapsos en que un punto no se revisó</li>
                    </ul>
                </div>

                <div class="grid gap-6 sm:grid-cols-5 lg:col-span-3">
                    {{-- Celular con foto estampada (ilustración) --}}
                    <div class="reveal sm:col-span-2" style="--retraso: 100ms">
                        <div class="telefono mx-auto max-w-[220px]">
                            <div class="telefono-pantalla">
                                <div class="foto-ejemplo" role="img" aria-label="Ilustración de una foto de rondín con sus datos estampados">
                                    <span class="foto-escaneo" aria-hidden="true"></span>
                                    <span class="absolute left-2 top-2 rounded bg-purple-600/80 px-1.5 py-0.5 text-[10px] font-semibold text-white">Ejemplo</span>
                                    <div class="estampa">
                                        <p>Guardia: J. Pérez</p>
                                        <p>Punto: Acceso norte</p>
                                        <p>20/12/2026 · 21:42</p>
                                        <p>19.43260, -99.13320</p>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center justify-between rounded-lg bg-green-500/15 px-2 py-1.5 text-[11px] font-semibold text-green-200">
                                    <span>Rondín registrado</span><span aria-hidden="true">✓</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tarjeta del reporte semanal (maqueta) --}}
                    <div class="reveal rounded-2xl bg-white p-5 text-slate-900 shadow-2xl shadow-black/40 sm:col-span-3" style="--retraso: 200ms" data-contadores>
                        <div class="flex items-start justify-between gap-2 border-b border-slate-200 pb-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Tu empresa de seguridad</p>
                                <p class="text-lg font-bold">Reporte de vigilancia</p>
                                <p class="text-xs text-slate-500">Predio de ejemplo · 7 días</p>
                            </div>
                            <span class="shrink-0 rounded bg-purple-100 px-2 py-1 text-[10px] font-semibold text-purple-800">Datos de demostración</span>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs text-slate-500">Cumplimiento</p>
                                <p class="text-2xl font-bold text-green-700"><span data-contar="97">97</span>%</p>
                                <div class="mt-2 h-1.5 overflow-hidden rounded bg-slate-200"><div class="barra-cumplimiento h-full rounded bg-green-600" style="--valor: 97%"></div></div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs text-slate-500">Rondines</p>
                                <p class="text-2xl font-bold"><span data-contar="336">336</span></p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs text-slate-500">Huecos sin rondín</p>
                                <p class="text-2xl font-bold text-amber-600"><span data-contar="5">5</span></p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs text-slate-500">Incidentes</p>
                                <p class="text-2xl font-bold text-red-700"><span data-contar="2">2</span></p>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold" aria-hidden="true">
                            <span class="rounded-lg bg-green-600 px-3 py-1.5 text-white">Compartir por WhatsApp</span>
                            <span class="rounded-lg bg-blue-700 px-3 py-1.5 text-white">Descargar PDF</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Beneficios ===== --}}
        <section id="beneficios" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <h2 class="reveal text-center text-3xl font-bold text-white sm:text-4xl">Gana la empresa. Gana el cliente.</h2>
                <div class="mt-12 grid gap-6 lg:grid-cols-2">
                    <article class="reveal beneficio rounded-2xl border border-blue-400/20 bg-gradient-to-br from-blue-600/15 to-slate-900 p-7">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-blue-300">Para la empresa de seguridad</h3>
                        <ul class="mt-5 space-y-4">
                            @foreach ([
                                ['Respaldo ante reclamos', 'Si el cliente pregunta, ahí está la foto, la hora y el lugar.'],
                                ['Supervisión sin estar ahí', 'Ves desde tu panel qué puntos se revisaron y cuáles no.'],
                                ['Guardias verificados', 'Revisas sus documentos antes de asignarles un predio.'],
                                ['Un diferenciador para vender', 'Ofrece a tus clientes algo que una bitácora de papel no da.'],
                            ] as [$titulo, $texto])
                                <li class="flex gap-3">
                                    <span class="mt-0.5 shrink-0">@include('partials.icono-check')</span>
                                    <div><p class="font-semibold text-white">{{ $titulo }}</p><p class="text-sm text-slate-300">{{ $texto }}</p></div>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                    <article class="reveal beneficio rounded-2xl border border-white/10 bg-gradient-to-br from-slate-800/60 to-slate-900 p-7" style="--retraso: 120ms">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-300">Para el dueño del predio</h3>
                        <ul class="mt-5 space-y-4">
                            @foreach ([
                                ['Sabe por lo que paga', 'Ve cuántas veces se revisó cada punto, no solo una factura.'],
                                ['Se entera de lo que pasó', 'Los incidentes vienen con foto y ubicación.'],
                                ['Sin instalar nada', 'Abre el reporte desde WhatsApp en su celular.'],
                                ['Lo puede archivar', 'El PDF queda para su administración o su seguro.'],
                            ] as [$titulo, $texto])
                                <li class="flex gap-3">
                                    <span class="mt-0.5 shrink-0">@include('partials.icono-check')</span>
                                    <div><p class="font-semibold text-white">{{ $titulo }}</p><p class="text-sm text-slate-300">{{ $texto }}</p></div>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                </div>
                <div class="reveal mt-10 text-center">
                    <a href="#demo" class="btn-primario inline-block rounded-xl px-6 py-3.5 font-semibold">Quiero verlo funcionando</a>
                </div>
            </div>
        </section>

        {{-- ===== Preguntas frecuentes ===== --}}
        <section id="preguntas" class="scroll-mt-20 border-y border-white/5 bg-slate-900/40">
            <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6">
                <h2 class="reveal text-center text-3xl font-bold text-white sm:text-4xl">Preguntas frecuentes</h2>
                <div class="mt-10 space-y-3">
                    @foreach ([
                        ['¿Necesito comprar lectores, etiquetas o equipos?', 'No. El guardia usa un celular con GPS y cámara, desde el navegador. Tú y tu cliente entran desde cualquier dispositivo.'],
                        ['¿El guardia puede hacer trampa con la ubicación?', 'Se lo ponemos difícil: el botón solo se activa dentro del radio del punto, el servidor vuelve a revisar la ubicación, la hora la pone el servidor y no el teléfono, y la foto se toma en ese momento. Ningún sistema por GPS es infalible; por eso cada rondín lleva foto.'],
                        ['¿Cómo recibe el reporte mi cliente?', 'Generas un enlace y se lo mandas por WhatsApp. Lo abre sin crear cuenta y también puede descargar el PDF. El enlace vence en 30 días y lo puedes anular antes.'],
                        ['¿Qué pasa cuando hay un incidente?', 'El guardia lo reporta con foto y ubicación, te llega el aviso en tu panel y aparece en el reporte semanal.'],
                        ['¿Cuánto cuesta?', 'Depende de tus predios y guardias. Te lo decimos en la demo, sin compromiso.'],
                        ['¿CuidApp reemplaza al 911?', 'No. CuidApp no es un servicio de emergencias. Si alguien está en peligro, hay que llamar al 911.'],
                    ] as [$pregunta, $respuesta])
                        <details class="reveal faq group rounded-xl border border-white/10 bg-slate-900/70" style="--retraso: {{ $loop->index * 60 }}ms">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-semibold text-white">
                                {{ $pregunta }}
                                <span class="faq-icono shrink-0 text-blue-300" aria-hidden="true">+</span>
                            </summary>
                            <p class="px-5 pb-5 text-sm leading-relaxed text-slate-300">{{ $respuesta }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== Solicitar demo ===== --}}
        <section id="demo" class="scroll-mt-20 relative overflow-hidden">
            <div class="hero-fondo opacity-60" aria-hidden="true"></div>
            <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-2">
                <div>
                    <h2 class="reveal text-3xl font-bold text-white sm:text-4xl">Míralo funcionar con tus propios predios.</h2>
                    <p class="reveal mt-4 text-lg text-slate-300">Déjanos tus datos y te escribimos para mostrarte CuidApp: el celular del guardia, tu panel y el reporte que recibe tu cliente.</p>
                    @if ($whatsappUrl)
                        <div class="reveal mt-8 rounded-2xl border border-green-400/20 bg-green-500/10 p-5">
                            <p class="font-semibold text-white">¿Prefieres WhatsApp?</p>
                            <p class="mt-1 text-sm text-slate-300">Escríbenos y lo platicamos por ahí.</p>
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-whatsapp mt-4 inline-flex items-center gap-2 rounded-xl px-5 py-3 font-semibold" data-whatsapp>
                                @include('partials.icono-whatsapp')
                                Abrir WhatsApp
                            </a>
                        </div>
                    @endif
                </div>

                <div class="reveal rounded-2xl border border-white/10 bg-slate-900/80 p-6 shadow-2xl shadow-blue-950/40 backdrop-blur sm:p-8">
                    @if ($demoEnviada)
                        <div class="py-8 text-center" role="status">
                            <p class="text-5xl text-green-400" aria-hidden="true">✓</p>
                            <p class="mt-4 text-xl font-bold text-white">¡Listo! Recibimos tu solicitud.</p>
                            <p class="mt-2 text-slate-300">Te escribimos al teléfono que nos dejaste para agendar la demo.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('demo.store') }}" class="space-y-4" novalidate>
                            @csrf
                            @if ($errores->any())
                                <p class="rounded-lg border border-red-400/30 bg-red-500/10 p-3 text-sm text-red-200" role="alert">Revisa los campos marcados.</p>
                            @endif
                            {{-- Trampa para bots: las personas no ven este campo. --}}
                            <div class="hidden" aria-hidden="true">
                                <label for="sitio_web">No llenes este campo</label>
                                <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                            </div>

                            <div>
                                <label for="nombre" class="campo-label">Tu nombre</label>
                                <input id="nombre" name="nombre" type="text" required autocomplete="name" value="{{ old('nombre') }}" class="campo" @error('nombre', 'demo') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                                @error('nombre', 'demo')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
                            </div>

                            <fieldset>
                                <legend class="campo-label">¿Quién eres?</legend>
                                <div class="mt-1 grid gap-2 sm:grid-cols-3">
                                    @foreach (SolicitudDemo::PERFILES as $valor => $texto)
                                        <label class="opcion">
                                            <input type="radio" name="perfil" value="{{ $valor }}" class="opcion-input" @checked(old('perfil', 'empresa_seguridad') === $valor)>
                                            <span>{{ $texto }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('perfil', 'demo')<p class="campo-error">{{ $message }}</p>@enderror
                            </fieldset>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="empresa" class="campo-label">Empresa <span class="font-normal text-slate-400">(opcional)</span></label>
                                    <input id="empresa" name="empresa" type="text" autocomplete="organization" value="{{ old('empresa') }}" class="campo">
                                </div>
                                <div>
                                    <label for="guardias" class="campo-label">Guardias <span class="font-normal text-slate-400">(opcional)</span></label>
                                    <select id="guardias" name="guardias" class="campo">
                                        <option value="">Elige</option>
                                        @foreach (SolicitudDemo::GUARDIAS as $g)
                                            <option value="{{ $g }}" @selected(old('guardias') === $g)>{{ $g }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="telefono" class="campo-label">Teléfono (WhatsApp)</label>
                                    <input id="telefono" name="telefono" type="tel" inputmode="tel" required autocomplete="tel" placeholder="10 dígitos" value="{{ old('telefono') }}" class="campo" @error('telefono', 'demo') aria-invalid="true" aria-describedby="telefono-error" @enderror>
                                    @error('telefono', 'demo')<p id="telefono-error" class="campo-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="email" class="campo-label">Correo <span class="font-normal text-slate-400">(opcional)</span></label>
                                    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" class="campo" @error('email', 'demo') aria-invalid="true" aria-describedby="email-error" @enderror>
                                    @error('email', 'demo')<p id="email-error" class="campo-error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label for="mensaje" class="campo-label">¿Algo que debamos saber? <span class="font-normal text-slate-400">(opcional)</span></label>
                                <textarea id="mensaje" name="mensaje" rows="3" maxlength="1000" class="campo">{{ old('mensaje') }}</textarea>
                            </div>

                            <button type="submit" class="btn-primario w-full rounded-xl px-6 py-3.5 text-base font-semibold">Solicitar demo</button>
                            <p class="text-center text-xs text-slate-400">Solo usamos tus datos para contactarte sobre CuidApp.</p>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        {{-- ===== Aviso 911 ===== --}}
        <div class="mx-auto max-w-6xl px-4 pb-24 sm:px-6 sm:pb-12">
            <p class="rounded-xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm text-amber-100" role="note">
                <strong>¿Alguien está en peligro? Llama al 911.</strong>
                CuidApp no es un servicio de emergencias y no sustituye esa llamada.
            </p>
        </div>
    </main>

    <footer class="border-t border-white/5 pb-24 pt-8 text-sm text-slate-400 sm:pb-8">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 sm:flex-row sm:px-6">
            <p>CuidApp · un producto de Mostrodev · {{ now()->year }}</p>
            <div class="flex gap-4">
                <a href="#demo" class="hover:text-white">Solicitar demo</a>
                <a href="{{ route('login') }}" class="hover:text-white">Entrar</a>
            </div>
        </div>
    </footer>

    {{-- Botón fijo en celular: la acción principal siempre a la mano. Se oculta al llegar al formulario. --}}
    <a href="#demo" class="btn-primario barra-movil fixed inset-x-4 bottom-4 z-30 rounded-xl px-6 py-3.5 text-center font-semibold shadow-2xl sm:hidden" data-barra-movil>Solicitar demo</a>
</body>
</html>
