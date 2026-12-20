<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Pantallas de acceso. $ancho permite una tarjeta más ancha (el registro). */
class GuestLayout extends Component
{
    public function __construct(public string $ancho = 'sm:max-w-md') {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
