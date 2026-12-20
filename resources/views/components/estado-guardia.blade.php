@props(['guardia', 'detalle' => false])
@php
    $estado = $guardia?->estadoGuardia() ?? 'activo';
    [$texto, $explicacion] = \App\Models\User::ESTADOS_GUARDIA[$estado];
    $colores = [
        'activo' => 'bg-green-900 text-green-200 border-green-700',
        'suspendido' => 'bg-yellow-900 text-yellow-100 border-yellow-600',
        'inactivo' => 'bg-red-900 text-red-100 border-red-700',
    ][$estado];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold {$colores}"]) }} title="{{ $explicacion }}">{{ $texto }}</span>
@if ($detalle)
    <span class="mt-1 block text-xs text-gray-400">{{ $explicacion }}</span>
@endif
