<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminVerificationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        return $request->session()->has('admin_verification')
            ? view('auth.admin-verification')
            : redirect()->route('login');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::query()->where('status', 'active')->find($request->session()->get('admin_verification'));

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $otp->verify($user, OtpService::ADMIN_LOGIN, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('Kode salah atau sudah kedaluwarsa.')]);
        }

        return LoginController::complete($request, $user);
    }
}
