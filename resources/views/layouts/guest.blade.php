<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.iconos')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $titulo ?? config('app.name', 'CuidApp') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=barlow:400,500,600|barlow-condensed:600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#070B14] text-gray-100 antialiased" style="font-family: Barlow, ui-sans-serif, system-ui, sans-serif">
        {{-- Pantallas de acceso: entrar, registrarse, recuperar la contraseña y confirmar el correo. --}}
        <div class="flex min-h-screen flex-col items-center px-4 py-8 sm:justify-center">
            <a href="/" class="block" aria-label="Ir a la portada de CuidApp">
                <x-application-logo class="h-24 w-auto sm:h-32" />
            </a>

            <div class="mt-6 w-full overflow-hidden rounded-xl border border-gray-800 bg-[#0F1626] px-6 py-6 shadow-xl {{ $ancho ?? 'sm:max-w-md' }}">
                {{ $slot }}
            </div>

            <p class="mt-6 max-w-md text-center text-xs text-gray-500">
                CuidApp no es un servicio de emergencias. Si estás en peligro, llama al 911.
            </p>

            @include('partials.pie', ['clase' => 'mt-8 w-full max-w-3xl border-t border-gray-800 pt-6'])
        </div>
    </body>
</html>
