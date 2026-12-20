<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
        @include('partials.iconos')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-gray-900 text-gray-100">
    <div class="min-h-screen flex">
        <!-- Sidebar solo para administradores -->
        @if (auth()->check() && auth()->user()->role === 'admin')
            {{-- En celular la barra lateral se oculta y sus enlaces pasan al menú (navigation.blade.php). --}}
            <aside class="fixed top-0 left-0 hidden h-full w-64 overflow-y-auto bg-gray-800 p-4 shadow-lg lg:block">
                <h1 class="text-2xl font-bold text-white mb-6">{{ config('app.name', 'Cuidapp') }}</h1>
                <nav>
                    <a href="{{ route('admin.dashboard') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-gray-700' : '' }}">Dashboard</a>
                    <a href="{{ route('admin.verify-documents') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.verify-documents') ? 'bg-gray-700' : '' }}">Verificar Documentos</a>
                    <a href="{{ route('admin.manage-profile-pictures') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.manage-profile-pictures') ? 'bg-gray-700' : '' }}">Fotos de Perfil</a>
                    <a href="{{ route('admin.clientes.index') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.clientes.*', 'admin.contratos-servicio.*') ? 'bg-gray-700' : '' }}">Clientes</a>
                    <a href="{{ route('admin.contratos') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.contratos', 'admin.contratos.*') ? 'bg-gray-700' : '' }}">Guardias asignados</a>
                    <a href="{{ route('admin.vigiladores') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.vigiladores') ? 'bg-gray-700' : '' }}">Vigiladores</a>
                    <a href="{{ route('admin.puntos.zonas') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.puntos.*') ? 'bg-gray-700' : '' }}">Predios y puntos</a>
                    <a href="{{ route('admin.relevos') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.relevos') ? 'bg-gray-700' : '' }}">Relevos</a>
                    <a href="{{ route('admin.reportes.index') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.reportes.*') ? 'bg-gray-700' : '' }}">Reportes</a>
                    <a href="{{ route('admin.solicitudes.index') }}" class="block py-2 px-4 text-gray-200 hover:bg-gray-700 rounded {{ request()->routeIs('admin.solicitudes.*') ? 'bg-gray-700' : '' }}">Solicitudes de demo</a>
                </nav>
            </aside>
            <div class="min-w-0 flex-1 lg:ml-64">
        @else
            <div class="min-w-0 flex-1">
        @endif

        @include('layouts.navigation')
        <header class="bg-gray-800 shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </header>
        <main>
            @if (session('status'))
        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
            <div class="bg-green-700 p-4 rounded-md text-white">
                {{ session('status') }}
            </div>
        </div>
    @endif
            {{ $slot }}
        </main>
    </div>
    @stack('scripts')
</body>
</html>
