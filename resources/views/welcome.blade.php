{{--
    Portada pública de CuidApp. Diseño aprobado por Florian el 20 dic 2026
    (lienzo "CuidApp · Portada"). Decisiones en docs/portada.md.

    Dos caminos:
    - Empresas de seguridad: "Solicitar demo" (formulario al final, guarda en
      solicitudes_demo) o WhatsApp de ventas.
    - Dueños de predios: "Regístrate como cliente" (va a /register).

    Reglas de los textos: nada de testimonios, logos ni cifras inventadas; lo
    que es ejemplo lo dice. No prometer lo que el servicio no garantiza.
    CuidApp no reemplaza al 911.

    El movimiento lo da resources/js/landing.js. Sin JS todo se ve, quieto;
    con "reducir movimiento" también.
--}}
@php
    use App\Models\SolicitudDemo;

    $whatsapp = config('cuidapp.whatsapp_ventas');
    $whatsappUrl = $whatsapp
        ? 'https://wa.me/'.preg_replace('/\D/', '', $whatsapp).'?text='.rawurlencode('Hola, quiero conocer CuidApp para mi empresa de seguridad.')
        : null;
    $errores = $errors->getBag('demo');
    $demoEnviada = session('demo_enviada');
    // Foto real del guardia: si se sube public/images/portada-guardia.jpg, se usa sola.
    $fotoGuardia = file_exists(public_path('images/portada-guardia.jpg')) ? asset('images/portada-guardia.jpg') : null;

    $puntos = [
        ['Acceso', 110, 250, '21:00'],
        ['Andén', 110, 96, '21:12'],
        ['Patio', 450, 96, '21:24'],
        ['Estacionamiento', 450, 250, '21:36'],
    ];
    $pasosCliente = [
        ['Crea tu cuenta', 'Nombre, correo, teléfono y dirección. Toma un par de minutos.'],
        ['Confirma tu correo', 'Te llega un enlace para activar tu cuenta.'],
        ['Da de alta tu predio y pide vigilancia', 'Desde tu panel registras el predio y solicitas guardias.'],
        ['Sigue cada turno', 'Cuando la empresa asigna a tus guardias, ves sus rondines y recibes tu reporte semanal.'],
    ];
    $paraEmpresa = [
        ['Respaldo ante reclamos', 'Si el cliente pregunta, ahí están la foto, la hora y el lugar.'],
        ['Supervisión a distancia', 'Desde tu panel ves qué puntos se revisaron y cuáles no.'],
        ['Guardias verificados', 'Revisas su identificación oficial antes de asignarles un predio.'],
        ['Algo que vender', 'Ofreces evidencia que una bitácora de papel no da.'],
    ];
    $paraDueno = [
        ['Sabe por lo que paga', 'Ve cuántas veces se revisó cada punto, no solo una factura.'],
        ['Se entera de lo que pasó', 'Los incidentes llegan con foto y ubicación.'],
        ['Sin instalar nada', 'Abre el reporte desde WhatsApp.'],
        ['Lo puede archivar', 'El PDF queda para su administración o su seguro.'],
    ];
    $preguntas = [
        ['¿Necesito comprar lectores, etiquetas o equipos?', 'No. El guardia usa un celular con GPS y cámara, desde el navegador. Tú y tu cliente entran desde cualquier dispositivo.'],
        ['¿El guardia puede hacer trampa con la ubicación?', 'Se lo ponemos difícil: el botón solo se activa dentro del radio, el servidor vuelve a revisar la ubicación, la hora la pone el servidor y la foto se toma en ese momento. Ningún sistema por GPS es infalible; por eso cada rondín lleva foto.'],
        ['¿Cómo recibe el reporte mi cliente?', 'Le mandas un enlace por WhatsApp. Lo abre sin crear cuenta y puede descargar el PDF. El enlace vence en 30 días y lo puedes anular antes.'],
        ['¿Qué pasa cuando hay un incidente?', 'El guardia lo reporta con foto y ubicación, te llega el aviso en tu panel y aparece en el reporte semanal.'],
        ['Soy dueño de un predio, ¿cómo empiezo?', 'Regístrate como cliente, confirma tu correo, da de alta tu predio y pide vigilancia desde tu panel.'],
        ['¿Cuánto cuesta?', 'Depende de tus predios y guardias. Te lo decimos en la demo, sin compromiso.'],
        ['¿CuidApp reemplaza al 911?', 'No. CuidApp no es un servicio de emergencias. Si alguien está en peligro, hay que llamar al 911.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CuidApp · El rondín que tu cliente sí puede ver</title>
    <meta name="description" content="Rondines con foto, hora del servidor y ubicación desde el celular del guardia, incidentes con evidencia y un reporte semanal para el dueño del predio por WhatsApp y PDF.">
    <meta name="theme-color" content="#070B14">
    <meta property="og:title" content="CuidApp · El rondín que tu cliente sí puede ver">
    <meta property="og:description" content="Rondines verificables con foto, hora y ubicación, y reporte semanal para el dueño del predio.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700&family=Barlow:wght@400;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
    {{-- Avisa al CSS que hay JS, para esconder lo que aparece al hacer scroll. Sin JS, todo queda visible. --}}
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="pt">
    <a href="#contenido" class="pt-saltar">Saltar al contenido</a>

    {{-- ===== Encabezado ===== --}}
    <header class="pt-top">
        <div class="pt-wrap pt-top-in">
            <a href="{{ route('home') }}" aria-label="CuidApp, inicio" class="pt-logo">
                <img src="{{ asset('images/cuidapp-logo-dark.svg') }}" alt="CuidApp" width="144" height="34">
            </a>
            <nav class="pt-nav" aria-label="Secciones">
                <a href="#como-funciona">Cómo funciona</a>
                <a href="#reporte">El reporte</a>
                <a href="#beneficios">Beneficios</a>
                <a href="#preguntas">Preguntas</a>
            </nav>
            <div class="pt-acciones">
                @auth
                    <a href="{{ url('/dashboard') }}" class="pt-link">Mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="pt-link">Entrar</a>
                    <a href="{{ route('register') }}" class="pt-link pt-link-borde pt-solo-ancho">Regístrate</a>
                @endauth
                <a href="#demo" class="pt-btn pt-btn-rojo pt-btn-chico">Solicitar demo</a>
            </div>
        </div>
    </header>

    <main id="contenido">
        {{-- ===== Hero ===== --}}
        <section class="pt-wrap pt-hero">
            <div class="pt-hero-texto">
                <p class="pt-marca reveal"><span class="pt-punto" aria-hidden="true"></span> Para empresas de seguridad y dueños de predios</p>
                <h1 class="pt-titulo pt-h1 reveal" style="--retraso: 80ms">El rondín que tu cliente sí puede ver.</h1>
                <p class="pt-bajada reveal" style="--retraso: 160ms">Tu guardia marca cada punto del predio desde su celular: foto en el momento, hora del servidor y ubicación. Tu cliente recibe cada semana un reporte que abre en WhatsApp.</p>
                <div class="pt-ctas reveal" style="--retraso: 240ms">
                    <a href="#demo" class="pt-btn pt-btn-rojo">Solicitar demo</a>
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="pt-btn pt-btn-linea" data-whatsapp>
                            @include('partials.icono-whatsapp') Escríbenos por WhatsApp
                        </a>
                    @endif
                </div>
                @guest
                    <p class="pt-cliente-linea reveal" style="--retraso: 300ms">¿Eres dueño de un predio? <a href="{{ route('register') }}">Regístrate como cliente</a></p>
                @endguest
                <dl class="pt-datos reveal" style="--retraso: 360ms">
                    <div><dt>Sin equipos extra</dt><dd>Solo el celular del guardia</dd></div>
                    <div><dt>Hora del servidor</dt><dd>No la del teléfono</dd></div>
                    <div><dt>Reporte semanal</dt><dd>Por WhatsApp y en PDF</dd></div>
                </dl>
            </div>

            {{-- Consola: el guardia recorre los puntos (ejemplo animado). Sin JS queda el estado final. --}}
            <figure class="pt-consola reveal" style="--retraso: 200ms">
                <div class="pt-consola-top">
                    <span class="pt-vivo"><span class="pt-punto" aria-hidden="true"></span> Turno nocturno en curso</span>
                    <span class="pt-ejemplo">Ejemplo</span>
                </div>
                <svg viewBox="0 0 560 330" role="img" aria-labelledby="mapa-titulo" data-rondin>
                    <title id="mapa-titulo">Ejemplo: un guardia recorre cuatro puntos de un predio y cada punto se marca como revisado.</title>
                    <rect width="560" height="330" fill="#0B1220"/>
                    <path d="M0 40 H560 M0 300 H560 M40 0 V330 M520 0 V330" stroke="#162036" stroke-width="16" fill="none"/>
                    <rect x="70" y="62" width="420" height="216" rx="2" fill="#0F1A2E" stroke="#4C8DFF" stroke-opacity=".55" stroke-width="1.5" stroke-dasharray="6 6"/>
                    <rect x="200" y="118" width="160" height="104" fill="#16213A" stroke="#26365A"/>
                    <text x="280" y="175" fill="#6B7A99" font-size="13" font-weight="600" text-anchor="middle">Nave</text>
                    <path data-ruta d="M110 250 V96 H450 V250" fill="none" stroke="#24344F" stroke-width="2.5" stroke-linejoin="round"/>
                    <path data-ruta-hecha d="M110 250 V96 H450 V250" fill="none" stroke="#4C8DFF" stroke-width="2.5" stroke-linejoin="round"/>
                    @foreach ($puntos as $i => [$nombre, $x, $y])
                        <g class="pt-pc revisado" data-punto="{{ $i }}">
                            <circle cx="{{ $x }}" cy="{{ $y }}" r="10" class="pt-pc-c"/>
                            <text x="{{ $x }}" y="{{ $y < 150 ? $y - 26 : $y + 36 }}" text-anchor="middle" class="pt-pc-n">{{ $nombre }}</text>
                        </g>
                    @endforeach
                    <g data-guardia transform="translate(450 250)">
                        <circle r="22" fill="#4C8DFF" fill-opacity=".18" class="pt-halo"/>
                        <circle r="7" fill="#FFFFFF" stroke="#004AAD" stroke-width="3"/>
                    </g>
                </svg>
                <ol class="pt-bitacora" aria-label="Bitácora del ejemplo">
                    @foreach ($puntos as $i => [$nombre, , , $hora])
                        <li class="revisado" data-fila="{{ $i }}">
                            <span class="pt-hora">{{ $hora }}</span>
                            <span>{{ $nombre }}</span>
                            <span class="pt-estado"><span class="pt-ok">✓ Revisado</span><span class="pt-pend">Pendiente</span></span>
                        </li>
                    @endforeach
                </ol>
            </figure>
        </section>

        {{-- ===== Franja de foto ===== --}}
        <section class="pt-foto{{ $fotoGuardia ? ' con-foto' : '' }}" @if ($fotoGuardia) style="--foto: url('{{ $fotoGuardia }}')" @endif>
            <div class="pt-wrap pt-foto-in">
                <p class="pt-titulo pt-foto-texto reveal">Antes: “sí pasé”.<br>Ahora: foto, hora y lugar.</p>
            </div>
        </section>

        {{-- ===== El problema ===== --}}
        <section class="pt-wrap pt-sec">
            <h2 class="pt-titulo pt-h2 reveal">¿Cómo demuestras hoy que el guardia sí pasó?</h2>
            <div class="pt-contraste">
                <div class="pt-lado reveal">
                    <p class="pt-sobre">Así se hace hoy</p>
                    <h3>Bitácora de papel</h3>
                    <div class="pt-papelito" aria-hidden="true">
                        <div>22:00 rondín sin novedad</div>
                        <div><s>23:00 rondín</s> 23:15 sin nov.</div>
                        <div>00:00 (lo mismo)</div>
                    </div>
                    <ul class="pt-lista pt-lista-mal">
                        <li>Se llena al final del turno, de memoria.</li>
                        <li>Fotos sueltas por WhatsApp, sin ubicación.</li>
                        <li>Ante un reclamo, es tu palabra contra la del cliente.</li>
                    </ul>
                </div>
                <div class="pt-lado pt-lado-bien reveal" style="--retraso: 120ms">
                    <p class="pt-sobre">Con CuidApp</p>
                    <h3>Un registro por cada punto</h3>
                    <div class="pt-registro">
                        <div class="pt-registro-cab"><span>Rondín registrado</span><span class="pt-ejemplo">Ejemplo</span></div>
                        <div class="pt-registro-cuerpo">
                            <div class="pt-mini" role="img" aria-label="Ilustración de una foto de rondín con sus datos estampados">
                                <span>J. Pérez · Acceso<br>20/12/2026 21:00<br>19.43260, -99.13320</span>
                            </div>
                            <dl>
                                <div><dt>Guardia</dt> <dd>J. Pérez</dd></div>
                                <div><dt>Punto</dt> <dd>Acceso, radio 25 m</dd></div>
                                <div><dt>Hora</dt> <dd>21:00:14 servidor</dd></div>
                                <div><dt>Distancia</dt> <dd>8 m del punto</dd></div>
                            </dl>
                        </div>
                    </div>
                    <ul class="pt-lista pt-lista-bien">
                        <li>El botón solo se activa cerca del punto.</li>
                        <li>La foto se toma ahí mismo y lleva sus datos estampados.</li>
                        <li>Todo queda listo para el reporte de la semana.</li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- ===== Cómo funciona ===== --}}
        <section id="como-funciona" class="pt-wrap pt-sec">
            <h2 class="pt-titulo pt-h2 reveal">Tres pasos, sin equipos extra.</h2>
            <ol class="pt-pasos">
                <li class="reveal">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="1.5"/><path d="M8 21h8M12 17v4M9 10.5l2 2 4-4"/></svg>
                    <p class="pt-sobre">Tú, en tu panel</p>
                    <h3>Marcas los puntos</h3>
                    <p>Accesos, andenes, estacionamientos. A cada punto le das un radio y cada cuánto debe pasar el guardia.</p>
                </li>
                <li class="reveal" style="--retraso: 120ms">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="6" y="2.5" width="12" height="19" rx="2"/><circle cx="12" cy="11" r="3"/><path d="M11 18.5h2"/></svg>
                    <p class="pt-sobre">El guardia, en su celular</p>
                    <h3>Hace su rondín</h3>
                    <p>El botón se activa solo dentro del radio. Foto en el momento, con guardia, hora y coordenadas estampadas.</p>
                </li>
                <li class="reveal" style="--retraso: 240ms">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 21l1.6-4.8A8.5 8.5 0 1 1 8 19.6L3 21z"/><path d="M9 11.5l2 2 4-4"/></svg>
                    <p class="pt-sobre">Tu cliente, en WhatsApp</p>
                    <h3>Recibe su reporte</h3>
                    <p>Cada semana: cumplimiento por punto, huecos sin revisión e incidentes. En enlace o PDF con el nombre de tu empresa.</p>
                </li>
            </ol>
        </section>

        {{-- ===== El reporte, como hoja impresa ===== --}}
        <section id="reporte" class="pt-papel">
            <div class="pt-wrap pt-papel-in">
                <div>
                    <h2 class="pt-titulo pt-h2 reveal">Un reporte que se entiende en un minuto.</h2>
                    <p class="pt-papel-texto reveal">Lo que tu cliente ve cada semana: qué se revisó, qué faltó y qué pasó. Sin crear cuenta, desde su celular.</p>
                    <ul class="pt-papel-lista reveal">
                        <li>Enlace para WhatsApp que vence en 30 días</li>
                        <li>PDF para archivar o presentar</li>
                        <li>Mapa con los puntos y los incidentes</li>
                        <li>Huecos: cuándo un punto no se revisó</li>
                    </ul>
                </div>
                <div class="pt-hoja reveal" style="--retraso: 120ms" data-contadores>
                    <span class="pt-sello">Datos de demostración</span>
                    <p class="pt-hoja-emp">Tu empresa de seguridad</p>
                    <p class="pt-hoja-titulo">Reporte de vigilancia</p>
                    <p class="pt-hoja-sub">Bodega industrial · 14 al 20 de diciembre</p>
                    <div class="pt-kpis">
                        <div><p>Cumplimiento</p><p class="pt-kpi pt-verde"><span data-contar="97">97</span>%</p></div>
                        <div><p>Rondines</p><p class="pt-kpi"><span data-contar="336">336</span></p></div>
                        <div><p>Huecos</p><p class="pt-kpi pt-ambar"><span data-contar="5">5</span></p></div>
                        <div><p>Incidentes</p><p class="pt-kpi pt-rojo"><span data-contar="2">2</span></p></div>
                    </div>
                    <div class="pt-barras">
                        @foreach ([['Acceso', 100], ['Andén', 98], ['Patio', 97], ['Estacionamiento', 92]] as [$p, $v])
                            <div><span>{{ $p }}</span><span class="pt-barra"><span style="--valor: {{ $v }}%" class="{{ $v < 95 ? 'media' : '' }}"></span></span><span class="pt-num">{{ $v }}%</span></div>
                        @endforeach
                    </div>
                    <div class="pt-hoja-pie" aria-hidden="true"><span>Compartir por WhatsApp</span><span>Descargar PDF</span></div>
                </div>
            </div>
        </section>

        {{-- ===== Beneficios ===== --}}
        <section id="beneficios" class="pt-wrap pt-sec">
            <h2 class="pt-titulo pt-h2 reveal">Gana tu empresa. Gana tu cliente.</h2>
            <div class="pt-dos">
                @foreach ([['Para tu empresa de seguridad', $paraEmpresa], ['Para el dueño del predio', $paraDueno]] as [$titulo, $lista])
                    <div class="reveal" style="--retraso: {{ $loop->index * 120 }}ms">
                        <h3 class="pt-col-titulo">{{ $titulo }}</h3>
                        <dl class="pt-beneficios">
                            @foreach ($lista as [$t, $d])
                                <div><dt>{{ $t }}</dt><dd>{{ $d }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ===== Registro de clientes ===== --}}
        <section id="cliente" class="pt-wrap pt-sec">
            <div class="pt-cliente reveal">
                <div>
                    <p class="pt-sobre">Para dueños y administradores de predios</p>
                    <h2 class="pt-titulo pt-h2">Regístrate como cliente.</h2>
                    <p class="pt-cliente-texto">Crea tu cuenta, da de alta tu predio y pide vigilancia. Desde tu panel ves cómo va cada turno.</p>
                    @auth
                        <a href="{{ url('/dashboard') }}" class="pt-btn pt-btn-blanco">Ir a mi panel</a>
                    @else
                        <a href="{{ route('register') }}" class="pt-btn pt-btn-blanco">Regístrate como cliente</a>
                        <p class="pt-cliente-ya">¿Ya tienes cuenta? <a href="{{ route('login') }}">Entra aquí</a></p>
                    @endauth
                </div>
                <ol class="pt-linea">
                    @foreach ($pasosCliente as [$t, $d])
                        <li @class(['ultimo' => $loop->last])><p class="pt-linea-t">{{ $t }}</p><p>{{ $d }}</p></li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ===== Preguntas ===== --}}
        <section id="preguntas" class="pt-wrap pt-sec pt-faq">
            <h2 class="pt-titulo pt-h2 reveal">Lo que nos preguntan.</h2>
            <div>
                @foreach ($preguntas as [$p, $r])
                    <details class="pt-preg" @if ($loop->first) open @endif>
                        <summary>{{ $p }}<span aria-hidden="true" class="pt-signo"></span></summary>
                        <p>{{ $r }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- ===== Solicitar demo ===== --}}
        <section id="demo" class="pt-demo">
            <div class="pt-wrap pt-demo-in">
                <div>
                    <h2 class="pt-titulo pt-h2-grande reveal">Míralo con tus propios predios.</h2>
                    <p class="pt-demo-texto reveal">Déjanos tus datos y te mostramos el celular del guardia, tu panel y el reporte que recibe tu cliente.</p>
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="pt-btn pt-btn-negro reveal" data-whatsapp>
                            @include('partials.icono-whatsapp') ¿Prefieres WhatsApp? Escríbenos
                        </a>
                    @endif
                </div>

                <div class="pt-form">
                    @if ($demoEnviada)
                        <div class="pt-gracias" role="status">
                            <p class="pt-gracias-ok" aria-hidden="true">✓</p>
                            <p class="pt-gracias-t">¡Listo! Recibimos tu solicitud.</p>
                            <p>Te escribimos al teléfono que nos dejaste para agendar la demo.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('demo.store') }}" novalidate>
                            @csrf
                            @if ($errores->any())
                                <p class="pt-alerta" role="alert">Revisa los campos marcados.</p>
                            @endif
                            {{-- Trampa para bots: las personas no ven este campo. --}}
                            <div hidden aria-hidden="true">
                                <label for="sitio_web">No llenes este campo</label>
                                <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="pt-campo">
                                <label for="nombre">Tu nombre</label>
                                <input id="nombre" name="nombre" type="text" required autocomplete="name" value="{{ old('nombre') }}" @error('nombre', 'demo') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                                @error('nombre', 'demo')<p id="nombre-error" class="pt-error">{{ $message }}</p>@enderror
                            </div>

                            <fieldset class="pt-campo">
                                <legend>¿Quién eres?</legend>
                                <div class="pt-chips">
                                    @foreach (SolicitudDemo::PERFILES as $valor => $texto)
                                        <label class="pt-chip">
                                            <input type="radio" name="perfil" value="{{ $valor }}" @checked(old('perfil', 'empresa_seguridad') === $valor)>
                                            <span>{{ $texto }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('perfil', 'demo')<p class="pt-error">{{ $message }}</p>@enderror
                            </fieldset>

                            <div class="pt-fila">
                                <div class="pt-campo">
                                    <label for="empresa">Empresa <small>(opcional)</small></label>
                                    <input id="empresa" name="empresa" type="text" autocomplete="organization" value="{{ old('empresa') }}">
                                </div>
                                <div class="pt-campo">
                                    <label for="guardias">Guardias <small>(opcional)</small></label>
                                    <select id="guardias" name="guardias">
                                        <option value="">Elige</option>
                                        @foreach (SolicitudDemo::GUARDIAS as $g)
                                            <option value="{{ $g }}" @selected(old('guardias') === $g)>{{ $g }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="pt-fila">
                                <div class="pt-campo">
                                    <label for="telefono">WhatsApp</label>
                                    <input id="telefono" name="telefono" type="tel" inputmode="tel" required autocomplete="tel" placeholder="10 dígitos" value="{{ old('telefono') }}" @error('telefono', 'demo') aria-invalid="true" aria-describedby="telefono-error" @enderror>
                                    @error('telefono', 'demo')<p id="telefono-error" class="pt-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="pt-campo">
                                    <label for="email">Correo <small>(opcional)</small></label>
                                    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" @error('email', 'demo') aria-invalid="true" aria-describedby="email-error" @enderror>
                                    @error('email', 'demo')<p id="email-error" class="pt-error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="pt-campo">
                                <label for="mensaje">¿Algo que debamos saber? <small>(opcional)</small></label>
                                <textarea id="mensaje" name="mensaje" rows="3" maxlength="1000">{{ old('mensaje') }}</textarea>
                            </div>

                            <button type="submit" class="pt-btn pt-btn-rojo pt-btn-ancho">Solicitar demo</button>
                            <p class="pt-nota">Solo usamos tus datos para contactarte sobre CuidApp.</p>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        {{-- ===== 911 ===== --}}
        <div class="pt-wrap">
            <p class="pt-911" role="note"><span class="pt-911-n" aria-hidden="true">911</span><span><strong>¿Alguien está en peligro? Llama al 911.</strong> CuidApp no es un servicio de emergencias y no sustituye esa llamada.</span></p>
        </div>
    </main>

    <footer class="pt-wrap pt-pie">
        <span>CuidApp · {{ now()->year }}</span>
        <span>Hecho por <a href="https://www.mostrodev.com" target="_blank" rel="noopener">Mostrodev</a></span>
    </footer>

    {{-- Botón fijo en celular; se esconde al llegar al formulario. --}}
    <a href="#demo" class="pt-btn pt-btn-rojo pt-barra-movil" data-barra-movil>Solicitar demo</a>
</body>
</html>
