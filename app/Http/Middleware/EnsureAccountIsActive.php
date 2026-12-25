<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Recheck the account status on every request and end the session when it is no longer active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => __('Akun kamu belum aktif atau dinonaktifkan. Hubungi admin.')]);
        }

        return $next($request);
    }
}
