<x-guest-layout>
    <h1 class="text-2xl font-bold uppercase tracking-wide text-white" style="font-family: 'Barlow Condensed', sans-serif">Reenviar confirmación</h1>
    <p class="mt-1 text-sm text-gray-400">Escribe el correo con el que te registraste y te mandamos un enlace nuevo. El anterior deja de servir.</p>

    <form method="POST" action="{{ route('confirmacion.reenviar.store') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <button type="submit" class="w-full rounded-lg bg-[#D71200] px-4 py-3 text-lg font-semibold text-white hover:bg-[#b80f00]">Mandar el enlace</button>
    </form>

    <div class="mt-6 border-t border-gray-800 pt-4 text-center text-sm text-gray-300">
        <a href="{{ route('login') }}" class="font-semibold text-white underline">Volver a entrar</a>
    </div>
</x-guest-layout>
