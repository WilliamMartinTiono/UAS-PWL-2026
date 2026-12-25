<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EventLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PinController extends Controller
{
    private const MAX_ATTEMPTS = 3;

    private const LOCK_SECONDS = 300;

    public function show(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('pin_verified')) {
            return redirect()->route('dashboard');
        }

        return view('auth.pin', ['isNew' => $request->user()->pin === null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->pin === null) {
            $data = $request->validate(['pin' => ['required', 'digits:6', 'confirmed']]);
            $user->forceFill(['pin' => $data['pin']])->save();
            EventLog::record('info', 'pin', 'PIN dibuat');
        } else {
            $data = $request->validate(['pin' => ['required', 'digits:6']]);
            $key = "pin:{$user->id}";

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                throw ValidationException::withMessages(['pin' => __('PIN salah 3 kali. Tunggu 5 menit.')]);
            }

            RateLimiter::hit($key, self::LOCK_SECONDS);

            if (! Hash::check($data['pin'], $user->pin)) {
                EventLog::record('warning', 'pin', 'PIN salah');

                if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->withErrors(['login' => __('PIN salah 3 kali. Tunggu 5 menit.')]);
                }

                throw ValidationException::withMessages(['pin' => __('PIN salah.')]);
            }

            RateLimiter::clear($key);
        }

        $request->session()->regenerate();
        $request->session()->put('pin_verified', true);

        return redirect()->intended(route('dashboard'));
    }
}
