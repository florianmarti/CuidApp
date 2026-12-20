<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Pantallas de acceso y páginas legales. $ancho permite una tarjeta más ancha; $titulo cambia el título de la pestaña. */
class GuestLayout extends Component
{
    public function __construct(public string $ancho = 'sm:max-w-md', public ?string $titulo = null) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
