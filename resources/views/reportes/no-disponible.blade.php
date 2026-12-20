<!DOCTYPE html>
<html lang="es">
<head>
        @include('partials.iconos')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Enlace no disponible · {{ $empresa }}</title>
    @vite('resources/css/app.css')
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-100 p-6 font-sans text-gray-900">
    <div class="max-w-md rounded-xl bg-white p-6 text-center shadow">
        <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">{{ $empresa }}</p>
        <h1 class="mt-2 text-xl font-bold">Este enlace ya no está disponible</h1>
        <p class="mt-2 text-gray-600">Venció o fue anulado. Pídele a tu empresa de seguridad un enlace nuevo.</p>
    </div>
</body>
</html>
