<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\AccountMessages;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
{
    $request->authenticate();

    $request->session()->regenerate();

    if (!$request->user()->is_confirmed) {
        Auth::logout();
        return redirect('/login')->with('error', 'Por favor, confirma tu correo primero.');
    }
    if ($request->user()->is_suspended) {
        Auth::logout();
        return redirect('/login')->with('error', AccountMessages::suspended());
    }

    if ($request->user()->is_inactive) {
        Auth::logout();
        return redirect('/')->with('error', AccountMessages::inactive());
    }

    return redirect()->intended(route('dashboard', absolute: false));
}

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
