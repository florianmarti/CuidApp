{{-- El tamaño lo da quien usa el componente (p. ej. class="h-9 w-auto"). Sin clase, queda chico. --}}
@php($clases = trim(preg_replace('/(^|\s)(block|hidden)(?=\s|$)/', ' ', $attributes->get('class', 'h-9 w-auto'))))
<img src="{{ asset('images/cuidapp-logo-light.svg') }}" alt="CuidApp" class="{{ $clases }} max-w-full object-contain dark:hidden">
<img src="{{ asset('images/cuidapp-logo-dark.svg') }}" alt="CuidApp" class="{{ $clases }} max-w-full object-contain hidden dark:block">
