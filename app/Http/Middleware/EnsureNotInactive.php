<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Support\AccountMessages;
use Illuminate\Support\Facades\Auth;

class EnsureNotInactive
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->is_suspended) {
                Auth::logout();
                return redirect('/login')->with('error', AccountMessages::suspended());
            }

            if ($user->is_inactive) {
                Auth::logout();
                return redirect('/')->with('error', AccountMessages::inactive());
            }
        }

        return $next($request);
    }
}
