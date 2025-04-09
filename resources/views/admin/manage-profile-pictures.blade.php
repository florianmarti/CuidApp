<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Gestionar Fotos de Perfil') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="bg-green-700 p-4 rounded-md mb-4 text-white">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Formulario de búsqueda -->
            <div class="mb-6">
                <form method="GET" action="{{ route('admin.manage-profile-pictures') }}" class="flex items-center">
                    <x-text-input id="search" name="search" type="text" class="w-full sm:w-1/2" placeholder="Buscar por nombre (ej. José, Rosario)" value="{{ request('search') }}" />
                    <x-primary-button class="ml-4">{{ __('Buscar') }}</x-primary-button>
                </form>
            </div>

            @forelse ($users as $user)
                @php
                    $selfie = $user->documents()->where('type', 'Selfie')
                                              ->where(function ($query) {
                                                  $query->where('verified', false)
                                                        ->orWhereNull('verified');
                                              })->first();
                @endphp
                @if ($selfie)
                    <div class="bg-white dark:bg-gray-800 p-6 mb-4 rounded-lg shadow-sm flex items-center">
                        <img src="{{ Storage::url('documents/' . $selfie->file_path) }}" alt="Selfie" class="w-16 h-16 rounded-full mr-4" onerror="this.src='https://via.placeholder.com/150'">
                        <div class="flex-1">
                            <p><strong>Usuario:</strong> {{ $user->name }} ({{ $user->role }})</p>
                            <div class="mt-2 flex space-x-4">
                                <!-- Botón Aprobar -->
                                <form method="POST" action="{{ route('admin.update-profile-picture', $user->id) }}">
                                    @csrf
                                    <x-primary-button>{{ __('Aprobar') }}</x-primary-button>
                                </form>
                                <!-- Botón Rechazar -->
                                <form method="POST" action="{{ route('admin.reject-profile-picture', $user->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-danger-button>{{ __('Rechazar') }}</x-danger-button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <p class="text-gray-600 dark:text-gray-400">No hay selfies pendientes de aprobación.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
