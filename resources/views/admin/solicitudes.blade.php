@php use App\Support\PhoneNumber; @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-200 leading-tight">Solicitudes de demo</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-sm text-gray-400">Personas que pidieron ver CuidApp desde la portada. Escríbeles por WhatsApp y márcalas como atendidas.</p>

            @if ($solicitudes->isEmpty())
                <p class="rounded-lg bg-gray-800 p-6 text-gray-300">Todavía no hay solicitudes.</p>
            @else
                <div class="space-y-3">
                    @foreach ($solicitudes as $s)
                        <article class="rounded-lg bg-gray-800 p-4 {{ $s->atendida ? 'opacity-60' : '' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold text-white">{{ $s->nombre }}@if ($s->empresa) · <span class="text-gray-300">{{ $s->empresa }}</span>@endif</h3>
                                    <p class="text-sm text-gray-400">
                                        {{ $s->perfilTexto() }}@if ($s->guardias) · {{ $s->guardias }} guardias @endif
                                        · {{ $s->created_at->timezone(config('cuidapp.zona_horaria'))->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $s->atendida ? 'bg-gray-700 text-gray-300' : 'bg-green-700 text-white' }}">
                                    {{ $s->atendida ? 'Atendida' : 'Pendiente' }}
                                </span>
                            </div>
                            @if ($s->mensaje)
                                <p class="mt-2 whitespace-pre-line text-sm text-gray-200">{{ $s->mensaje }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                                <a href="{{ PhoneNumber::whatsappUrl($s->telefono) }}" target="_blank" rel="noopener" class="rounded-lg bg-green-600 px-3 py-2 font-semibold text-white hover:bg-green-500">WhatsApp {{ PhoneNumber::display($s->telefono) }}</a>
                                @if ($s->email)
                                    <a href="mailto:{{ $s->email }}" class="rounded-lg border border-gray-600 px-3 py-2 text-gray-200 hover:border-gray-400">{{ $s->email }}</a>
                                @endif
                                @if ($s->cliente)
                                    <a href="{{ route('admin.clientes.show', $s->cliente) }}" class="rounded-lg border border-gray-600 px-3 py-2 text-gray-200 hover:border-gray-400">Ver cliente</a>
                                @else
                                    <a href="{{ route('admin.clientes.create', ['solicitud' => $s->id]) }}" class="rounded-lg bg-[#D71200] px-3 py-2 font-semibold text-white hover:bg-red-700">Convertir en cliente</a>
                                @endif
                                <form method="POST" action="{{ route('admin.solicitudes.atender', $s) }}">
                                    @csrf
                                    <button class="rounded-lg border border-gray-600 px-3 py-2 text-gray-200 hover:border-gray-400">
                                        {{ $s->atendida ? 'Marcar pendiente' : 'Marcar atendida' }}
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-4">{{ $solicitudes->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
