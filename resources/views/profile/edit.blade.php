<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Perfil') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-700 p-4 rounded-md text-white">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Notificaciones -->
            @forelse ($notifications as $notification)
                <div class="p-4 bg-gray-100 dark:bg-gray-700 rounded-md text-gray-800 dark:text-gray-200">
                    {{ $notification->message }}
                </div>
            @empty
                <div class="p-4 bg-gray-100 dark:bg-gray-700 rounded-md text-gray-600 dark:text-gray-400">
                    No hay notificaciones pendientes.
                </div>
            @endforelse

            <!-- Mostrar foto de perfil -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="flex items-center mb-4">
                    <img src="{{ $user->profile_picture && $user->profile_picture_approved ? route('profile.photo') : asset('images/avatar-placeholder.svg') }}"
                        alt="Profile Picture" class="w-24 h-24 rounded-full mr-4">
                    <div>
                        <h3 class="text-lg font-semibold dark:text-gray-200">{{ $user->name }}</h3>
                        <p class="text-sm dark:text-gray-400">{{ $user->role }}</p>
                        @if ($user->profile_picture && !$user->profile_picture_approved)
                            <p class="text-sm text-yellow-600">Selfie pendiente de aprobación</p>
                        @elseif (!$user->profile_picture)
                            <p class="text-sm text-gray-600 dark:text-gray-400">Aún no has subido una selfie</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Información editable -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
                    @csrf
                    @method('patch')
                    <div>
                        <x-input-label for="name" :value="__('Nombre')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                            :value="old('name', $user->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="email" :value="__('Email')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                            :value="old('email', $user->email)" required :disabled="$user->email_verified_at ? true : false" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        @if (!$user->email_verified_at)
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">Verifica tu email para que sea visible y no editable.</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Guardar') }}</x-primary-button>
                    </div>
                </form>
            </div>

            <!-- Información verificada -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <h3 class="text-lg font-semibold dark:text-gray-200 mb-4">Información verificada</h3>
                <p><strong>Teléfono:</strong> {{ $user->phone_number ? \App\Support\PhoneNumber::display($user->phone_number) : 'No registrado' }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    <strong>Estado del teléfono:</strong>
                    @if ($user->phone_verified)
                        <span class="text-green-600">Verificado</span>
                    @elseif ($user->phone_number)
                        <span class="text-yellow-600">Pendiente de verificación</span>
                    @else
                        El administrador se comunicará contigo para confirmar tu número
                    @endif
                </p>

                <h4 class="mt-4 font-semibold dark:text-gray-200">Documentos</h4>
                @php
                    $documentTypes = $user->role === 'vigilador'
                        ? [\App\Models\Document::IDENTIFICACION, 'Antecedentes penales', 'Comprobante de dirección', 'Selfie']
                        : [\App\Models\Document::IDENTIFICACION, 'Comprobante de dirección', 'Selfie'];
                @endphp
                @foreach ($documentTypes as $type)
                    <p class="mt-2">
                        <strong>{{ $type }}:</strong>
                        @if (array_key_exists($type, $documents))
                            @if ($documents[$type] == true || $documents[$type] === 1)
                                <span class="text-green-600">Verificado</span>
                            @elseif ($documents[$type] === false || $documents[$type] === 0)
                                <span class="text-red-600">Rechazado, en breve el administrador se comunicará para verificar esta información personalmente</span>
                            @else
                                <span class="text-yellow-600">Pendiente de verificación</span>
                            @endif
                        @else
                            No subido
                        @endif
                    </p>
                @endforeach
            </div>

            <!-- Subida de documentos y selfie -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <form method="POST" action="{{ route('profile.document') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <x-input-label for="type" :value="__('Tipo de documento')" />
                        <select id="type" name="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="{{ \App\Models\Document::IDENTIFICACION }}">Identificación oficial (INE, licencia de conducir o pasaporte)</option>
                            <option value="Comprobante de dirección">Comprobante de dirección</option>
                            @if (auth()->user()->role === 'vigilador')
                                <option value="Antecedentes penales">Antecedentes penales</option>
                            @endif
                            <option value="Selfie">Selfie</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="document" :value="__('Documento o Selfie')" />
                        <x-text-input id="document" name="document" type="file" class="mt-1 block w-full" accept=".pdf,.jpg,.png,image/*" />
                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">Formatos permitidos: PDF, JPG, PNG. Tamaño máximo: 2 MB. Para selfies, usa una imagen clara.</p>
                        <x-input-error :messages="$errors->get('document')" class="mt-2" />
                    </div>
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Subir documento o selfie') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
