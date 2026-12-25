<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EventLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 3;

    private const LOCK_SECONDS = 300;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = User::query()->where('username', $data['login'])->orWhere('email', $data['login'])->first();
        // Username and email of one account share the same counter.
        $key = sha1(($user?->id ?? Str::lower($data['login'])).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts("login-lock:{$key}", 1)) {
            $this->failLocked($request, RateLimiter::availableIn("login-lock:{$key}"));
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->failAttempt($request, $key, $data['login'], $user);
        }

        RateLimiter::clear("login:{$key}");

        if (! $user->isActive()) {
            EventLog::record('warning', 'login', 'Login ditolak: status akun '.$user->status, $user);

            throw ValidationException::withMessages(['login' => $user->status === 'pending'
                ? __('Akun kamu masih menunggu persetujuan admin.')
                : __('Akun kamu dinonaktifkan. Hubungi admin.')]);
        }

        if ($user->isAdmin() && $user->trustedIps()->exists() && ! $user->trustedIps()->where('ip', $request->ip())->exists()) {
            return $this->challengeAdmin($request, $user, $otp);
        }

        return self::complete($request, $user);
    }

    /**
     * Start the authenticated session. The PIN is still required before any page opens.
     */
    public static function complete(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            $user->trustedIps()->firstOrCreate(['ip' => $request->ip()]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(['pin_verified', 'admin_verification']);
        EventLog::record('info', 'login', 'Login berhasil');

        return redirect()->route('pin.show');
    }

    public function destroy(Request $request): RedirectResponse
    {
        EventLog::record('info', 'logout', 'Logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function challengeAdmin(Request $request, User $user, OtpService $otp): RedirectResponse
    {
        EventLog::record('warning', 'login-anomaly', 'Login admin dari IP baru: '.$request->ip(), $user);
        $request->session()->regenerate();
        $request->session()->put('admin_verification', $user->id);
        $sent = $otp->send(
            $user,
            OtpService::ADMIN_LOGIN,
            __('Peringatan: login admin dari IP berbeda'),
            __('Ada percobaan login ke akun admin dari IP :ip (:device). Jika ini kamu, masukkan kode di bawah. Jika bukan, segera ganti password.', [
                'ip' => $request->ip(),
                'device' => EventLog::describeDevice((string) $request->userAgent()),
            ]),
            route('admin-verification.show'),
            __('Masukkan kode'),
        );

        $redirect = redirect()->route('admin-verification.show');

        return $sent ? $redirect : $redirect->withErrors(['code' => __('Email gagal dikirim. Periksa pengaturan email aplikasi.')]);
    }

    private function failAttempt(Request $request, string $key, string $login, ?User $user): never
    {
        $attempts = RateLimiter::hit("login:{$key}", self::LOCK_SECONDS);
        EventLog::record('warning', 'login', 'Login gagal: '.Str::limit($login, 60), $user);

        if ($attempts >= self::MAX_ATTEMPTS) {
            RateLimiter::clear("login:{$key}");
            RateLimiter::hit("login-lock:{$key}", self::LOCK_SECONDS);
            $this->failLocked($request, self::LOCK_SECONDS);
        }

        throw ValidationException::withMessages([
            'login' => __('Username atau password salah. Sisa percobaan: :count.', ['count' => self::MAX_ATTEMPTS - $attempts]),
        ]);
    }

    private function failLocked(Request $request, int $seconds): never
    {
        $request->session()->flash('locked_seconds', $seconds);

        throw ValidationException::withMessages(['login' => __('Terlalu banyak percobaan. Tunggu 5 menit sebelum login lagi.')]);
    }
}
