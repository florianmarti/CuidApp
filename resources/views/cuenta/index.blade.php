@php use App\Support\Dinero; @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Mi cuenta</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-aviso-911 />
            <x-mensajes-flash />

            @forelse ($casas as $casa)
                <div class="bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-100">
                    <div class="flex flex-wrap justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-semibold">{{ $casa->direccion() }}</h3>
                            <p class="text-sm text-gray-400">{{ $casa->zona->name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-400">Saldo pendiente</p>
                            <p class="text-xl font-semibold">{{ Dinero::formato($casa->saldoPendienteCentavos()) }}</p>
                        </div>
                    </div>

                    <table class="w-full mt-4 text-sm">
                        <thead class="text-left text-gray-400">
                            <tr>
                                <th class="py-2">Concepto</th>
                                <th>Vence</th>
                                <th>Monto</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($casa->cargos as $cargo)
                                <tr class="border-t border-gray-700">
                                    <td class="py-2">{{ $cargo->concepto }}</td>
                                    <td>{{ $cargo->vence_el->format('d/m/Y') }}</td>
                                    <td>
                                        {{ Dinero::formato($cargo->monto_centavos) }}
                                        @if ($cargo->estaPendiente() && $cargo->pagos->isNotEmpty())
                                            <span class="block text-xs text-gray-400">Te falta {{ Dinero::formato($cargo->restanteCentavos()) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $cargo->estadoVisible() }}</td>
                                    <td class="text-right">
                                        @if ($cargo->estaPendiente())
                                            <form method="POST" action="{{ route('cuenta.pagar', $cargo) }}">
                                                @csrf
                                                <x-primary-button>Pagar con tarjeta o SPEI</x-primary-button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-2 text-gray-400">Todavía no tienes adeudos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <p class="mt-4 text-xs text-gray-400">
                        El pago se procesa en una página segura de Stripe; CuidApp no ve ni guarda los datos de tu tarjeta.
                        Si eliges SPEI, Stripe te da una CLABE para transferir y tu pago se refleja cuando llega el dinero.
                        ¿Pagaste en efectivo? Tu comité lo registra aquí.
                    </p>
                </div>
            @empty
                <div class="bg-gray-800 shadow-sm sm:rounded-lg p-6 text-gray-100">
                    Todavía no estás vinculado a ninguna casa. Pídele a tu comité que te agregue con el correo de tu cuenta.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
