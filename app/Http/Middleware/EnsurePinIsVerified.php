<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePinIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->pin === null || ! $request->session()->get('pin_verified')) {
            return redirect()->route('pin.show');
        }

        return $next($request);
    }
}
