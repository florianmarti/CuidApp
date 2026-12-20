<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">{{ $cliente->exists ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
    </x-slot>

    @php($campo = 'mt-1 block w-full rounded-md border-gray-600 bg-gray-700 text-gray-100')

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-gray-800 p-6 text-gray-100 shadow-sm">
                @if ($solicitud)
                    <p class="mb-4 rounded-md border border-gray-600 p-3 text-sm text-gray-300">
                        Datos tomados de la solicitud de demo del {{ $solicitud->created_at->timezone(config('cuidapp.zona_horaria'))->format('d/m/Y') }}. Revísalos antes de guardar.
                    </p>
                @endif

                <form method="POST" action="{{ $cliente->exists ? route('admin.clientes.update', $cliente) : route('admin.clientes.store') }}" class="space-y-4">
                    @csrf
                    @if ($cliente->exists) @method('PATCH') @endif
                    @if ($solicitud) <input type="hidden" name="solicitud_demo_id" value="{{ $solicitud->id }}"> @endif

                    <div>
                        <x-input-label for="nombre" value="Nombre de la persona" class="text-gray-200" />
                        <input id="nombre" name="nombre" class="{{ $campo }}" value="{{ old('nombre', $cliente->nombre) }}" required maxlength="255">
                        <x-input-error :messages="$errors->get('nombre')" class="mt-2 text-red-300" />
                    </div>
                    <div>
                        <x-input-label for="empresa" value="Empresa o predio (opcional)" class="text-gray-200" />
                        <input id="empresa" name="empresa" class="{{ $campo }}" value="{{ old('empresa', $cliente->empresa) }}" maxlength="255">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="telefono" value="Teléfono" class="text-gray-200" />
                            <input id="telefono" name="telefono" type="tel" class="{{ $campo }}" value="{{ old('telefono', $cliente->telefono ? \App\Support\PhoneNumber::display($cliente->telefono) : '') }}" placeholder="10 dígitos">
                            <x-input-error :messages="$errors->get('telefono')" class="mt-2 text-red-300" />
                        </div>
                        <div>
                            <x-input-label for="correo" value="Correo" class="text-gray-200" />
                            <input id="correo" name="correo" type="email" class="{{ $campo }}" value="{{ old('correo', $cliente->correo) }}">
                            <x-input-error :messages="$errors->get('correo')" class="mt-2 text-red-300" />
                        </div>
                    </div>
                    <div>
                        <x-input-label for="user_id" value="Su cuenta en CuidApp (si ya tiene)" class="text-gray-200" />
                        <select id="user_id" name="user_id" class="{{ $campo }}">
                            <option value="">No tiene cuenta</option>
                            @foreach ($cuentas as $cuenta)
                                <option value="{{ $cuenta->id }}" @selected((int) old('user_id', $cliente->user_id) === $cuenta->id)>{{ $cuenta->name }} · {{ $cuenta->email }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-400">Si no tiene cuenta, le compartes el enlace del reporte de su predio desde Reportes.</p>
                        <x-input-error :messages="$errors->get('user_id')" class="mt-2 text-red-300" />
                    </div>
                    <div>
                        <x-input-label for="notas" value="Notas" class="text-gray-200" />
                        <textarea id="notas" name="notas" rows="3" maxlength="2000" class="{{ $campo }}">{{ old('notas', $cliente->notas) }}</textarea>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button class="rounded-md bg-[#D71200] px-4 py-2 font-semibold text-white hover:bg-red-700">Guardar</button>
                        <a href="{{ $cliente->exists ? route('admin.clientes.show', $cliente) : route('admin.clientes.index') }}" class="text-sm text-gray-300 underline">Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
