<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EventLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = $this->findUser($data['email']);

        if ($user) {
            $otp->send(
                $user,
                OtpService::PASSWORD_RESET,
                __('Kode OTP ganti password'),
                __('Gunakan kode ini untuk membuat password baru.'),
                route('password.code'),
                __('Buka halaman ganti password'),
            );
            EventLog::record('info', 'password-reset', 'Kode OTP diminta', $user);
        }

        // The answer is the same whether or not the address exists.
        return redirect()->route('password.code')
            ->with('reset_email', $data['email'])
            ->with('success', __('Jika email terdaftar dan aktif, kode OTP sudah dikirim.'));
    }

    public function code(): View
    {
        return view('auth.reset-code');
    }

    public function verify(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'code' => ['required', 'digits:6']]);
        $user = $this->findUser($data['email']);

        if (! $user || ! $otp->verify($user, OtpService::PASSWORD_RESET, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('Kode salah atau sudah kedaluwarsa.')]);
        }

        $request->session()->regenerate();
        $request->session()->put('password_reset', ['user' => $user->id, 'until' => now()->addMinutes(10)->timestamp]);

        return redirect()->route('password.edit');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        return $this->verifiedUser($request)
            ? view('auth.reset-password')
            : redirect()->route('password.request');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if (! $user) {
            return redirect()->route('password.request');
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        // The PIN is cleared too, so this is also the way back in after forgetting it.
        $user->forceFill(['password' => $data['password'], 'pin' => null, 'remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $request->session()->forget('password_reset');
        EventLog::record('warning', 'password-reset', 'Password diganti lewat OTP', $user);

        return redirect()->route('login')->with('success', __('Password sudah diganti. Login lalu buat PIN baru.'));
    }

    private function findUser(string $email): ?User
    {
        return User::query()->where('email', $email)->where('status', 'active')->first();
    }

    private function verifiedUser(Request $request): ?User
    {
        $reset = $request->session()->get('password_reset');

        return $reset && $reset['until'] >= now()->timestamp
            ? User::query()->where('status', 'active')->find($reset['user'])
            : null;
    }
}
