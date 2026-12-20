<!DOCTYPE html>
<html lang="es">
<head>
        @include('partials.iconos')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Que no aparezca en buscadores ni se guarde en cachés compartidas. --}}
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Reporte de vigilancia · {{ $reporte['zona']->name }} · {{ $reporte['empresa'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/reporte-mapa.js'])
</head>
<body class="bg-gray-100 font-sans antialiased">
    <main class="px-3 py-6 sm:px-6">
        @include('reportes._contenido', ['reporte' => $reporte, 'urlFoto' => $urlFoto, 'urlPdf' => $urlPdf])
        <p class="mx-auto mt-4 max-w-4xl text-center text-xs text-gray-500">
            Enlace válido hasta el {{ $enlace->expira_en->setTimezone(config('cuidapp.zona_horaria'))->format('d/m/Y') }}.
        </p>
    </main>
</body>
</html>
