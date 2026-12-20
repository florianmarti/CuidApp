<x-guest-layout ancho="sm:max-w-xl">
    <h1 class="text-2xl font-bold uppercase tracking-wide text-white" style="font-family: 'Barlow Condensed', sans-serif">Crear mi cuenta</h1>
    <p class="mt-1 text-sm text-gray-400">Primero dinos quién eres. Después te mandamos un correo para confirmar tu cuenta.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4">
        @csrf

        <x-input-error :messages="$errors->get('error')" class="mb-2" />

        {{-- Cliente o guardia: cambia lo que pasa después del registro. --}}
        <fieldset>
            <legend class="text-sm font-semibold text-gray-200">¿Cómo vas a usar CuidApp?</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <label class="cursor-pointer rounded-lg border border-gray-700 bg-gray-900/60 p-4 has-[:checked]:border-[#D71200] has-[:checked]:bg-[#D71200]/10">
                    <span class="flex items-center gap-2">
                        <input type="radio" name="role" value="user" required @checked(old('role') === 'user') class="border-gray-600 bg-gray-900 text-[#D71200] focus:ring-[#D71200]">
                        <span class="font-semibold text-white">Soy cliente</span>
                    </span>
                    <span class="mt-1 block text-sm text-gray-400">Tengo un predio, una casa o un negocio y quiero contratar vigilancia.</span>
                </label>
                <label class="cursor-pointer rounded-lg border border-gray-700 bg-gray-900/60 p-4 has-[:checked]:border-[#D71200] has-[:checked]:bg-[#D71200]/10">
                    <span class="flex items-center gap-2">
                        <input type="radio" name="role" value="vigilador" required @checked(old('role') === 'vigilador') class="border-gray-600 bg-gray-900 text-[#D71200] focus:ring-[#D71200]">
                        <span class="font-semibold text-white">Soy guardia</span>
                    </span>
                    <span class="mt-1 block text-sm text-gray-400">Trabajo cuidando predios. Subo mis documentos y el administrador los revisa antes de ofrecerme un lugar.</span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </fieldset>

        <div>
            <x-input-label for="name" value="Nombre completo" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <p class="mt-1 text-xs text-gray-400">Usa un correo que revises: ahí te llega el enlace para confirmar la cuenta.</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="phone_number" value="Teléfono (celular)" />
                <x-text-input id="phone_number" class="mt-1 block w-full" type="tel" name="phone_number" :value="old('phone_number')" required placeholder="10 dígitos, ej. 55 1234 5678" autocomplete="tel" />
                <x-input-error :messages="$errors->get('phone_number')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="address" value="Dirección" />
                <x-text-input id="address" class="mt-1 block w-full" type="text" name="address" :value="old('address')" required autocomplete="street-address" />
                <x-input-error :messages="$errors->get('address')" class="mt-2" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="password" :value="__('Password')" />
                <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <button type="submit" class="w-full rounded-lg bg-[#D71200] px-4 py-3 text-lg font-semibold text-white hover:bg-[#b80f00] focus:outline-none focus:ring-2 focus:ring-[#D71200] focus:ring-offset-2 focus:ring-offset-[#0F1626]">
            {{ __('Register') }}
        </button>
    </form>

    <div class="mt-6 border-t border-gray-800 pt-4 text-center text-sm text-gray-300">
        <a href="{{ route('login') }}" class="font-semibold text-white underline">{{ __('Already registered?') }}</a>
    </div>
</x-guest-layout>
