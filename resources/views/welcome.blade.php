<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CuidApp · Rondines verificables para empresas de seguridad</title>
    <meta name="description" content="Rondines con foto, hora y ubicación, incidentes y reporte semanal para el dueño del predio.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-900 font-sans text-gray-100 antialiased">
    <header class="mx-auto flex max-w-5xl items-center justify-between px-4 py-5 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold text-white">
            <x-application-logo class="h-8 w-auto fill-current text-green-400" />
            CuidApp
        </a>
        <nav class="flex items-center gap-2 text-sm">
            @auth
                <a href="{{ url('/dashboard') }}" class="rounded-lg bg-green-600 px-4 py-2 font-semibold text-white hover:bg-green-500">Ir a mi panel</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg bg-green-600 px-4 py-2 font-semibold text-white hover:bg-green-500">Entrar</a>
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-5xl px-4 pb-16 sm:px-6">
        <section class="py-10 sm:py-16">
            <p class="text-sm font-semibold uppercase tracking-wide text-green-400">Para empresas de seguridad</p>
            <h1 class="mt-3 text-3xl font-bold leading-tight text-white sm:text-5xl">
                Demuestra cada rondín con foto, hora y ubicación.
            </h1>
            <p class="mt-4 max-w-2xl text-base text-gray-300 sm:text-lg">
                El guardia marca cada punto del recorrido desde su celular. El dueño del predio recibe cada semana un reporte
                que puede abrir por WhatsApp o descargar en PDF.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="rounded-lg bg-green-600 px-6 py-3 text-center font-semibold text-white hover:bg-green-500">Entrar a CuidApp</a>
                <a href="#como-funciona" class="rounded-lg border border-gray-600 px-6 py-3 text-center font-semibold text-gray-200 hover:border-gray-400">Cómo funciona</a>
            </div>
        </section>

        <section id="como-funciona" class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <h2 class="font-semibold text-white">Rondines verificables</h2>
                <p class="mt-2 text-sm text-gray-400">El botón se activa solo cerca del punto. La foto se toma en el momento y lleva estampados guardia, hora y coordenadas.</p>
            </article>
            <article class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <h2 class="font-semibold text-white">Incidentes con evidencia</h2>
                <p class="mt-2 text-sm text-gray-400">El guardia reporta con foto y ubicación, y el administrador recibe el aviso al instante.</p>
            </article>
            <article class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <h2 class="font-semibold text-white">Reporte semanal</h2>
                <p class="mt-2 text-sm text-gray-400">Cumplimiento por punto, huecos sin revisión e incidentes en un mapa. Enlace para WhatsApp y PDF con el nombre de tu empresa.</p>
            </article>
        </section>

        <p class="mt-10 rounded-lg border border-yellow-700 bg-yellow-950 p-4 text-sm text-yellow-100">
            CuidApp no es un servicio de emergencias. Si alguien está en peligro, llama al 911.
        </p>
    </main>

    <footer class="border-t border-gray-800 py-6 text-center text-xs text-gray-500">
        CuidApp · {{ now()->year }}
    </footer>
</body>
</html>
