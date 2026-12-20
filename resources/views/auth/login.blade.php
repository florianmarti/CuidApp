<x-guest-layout>
    <h1 class="text-2xl font-bold uppercase tracking-wide text-white" style="font-family: 'Barlow Condensed', sans-serif">Entrar</h1>
    <p class="mt-1 text-sm text-gray-400">Guardias, clientes y administradores entran por aquí.</p>

    <x-auth-session-status class="mt-4 rounded-md bg-green-900/60 p-3" :status="session('status')" />

    @if (session('error'))
        <div class="mt-4 rounded-md bg-red-900/60 p-3 text-sm text-red-100">
            {{ session('error') }}
            @if (str_contains(session('error'), 'confirma'))
                <a href="{{ route('confirmacion.reenviar') }}" class="mt-1 block font-semibold underline">Mándame otro enlace de confirmación</a>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-gray-300">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-gray-600 bg-gray-900 text-[#D71200] focus:ring-[#D71200]">
            {{ __('Remember me') }}
        </label>

        <button type="submit" class="w-full rounded-lg bg-[#D71200] px-4 py-3 text-lg font-semibold text-white hover:bg-[#b80f00] focus:outline-none focus:ring-2 focus:ring-[#D71200] focus:ring-offset-2 focus:ring-offset-[#0F1626]">
            {{ __('Log in') }}
        </button>

        <div class="flex flex-col gap-2 text-sm sm:flex-row sm:justify-between">
            @if (Route::has('password.request'))
                <a class="text-gray-300 underline hover:text-white" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
            <a class="text-gray-300 underline hover:text-white" href="{{ route('confirmacion.reenviar') }}">¿No te llegó el correo de confirmación?</a>
        </div>
    </form>

    <div class="mt-6 border-t border-gray-800 pt-4 text-center text-sm text-gray-300">
        ¿No tienes cuenta?
        <a href="{{ route('register') }}" class="font-semibold text-white underline">Regístrate</a>
    </div>
</x-guest-layout>
