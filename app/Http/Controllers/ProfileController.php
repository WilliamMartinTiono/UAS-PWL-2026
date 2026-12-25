<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Services\UploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.profile', ['user' => $request->user()]);
    }

    public function update(Request $request, UploadService $uploads): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'photo' => UploadService::IMAGE,
            // Email receives the reset and admin codes, so changing it needs the password.
            'email_password' => [Rule::requiredIf($request->input('email') !== $user->email), 'nullable', 'current_password'],
        ]);
        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'photo' => $uploads->store($request->file('photo'), 'profiles', $user->photo),
        ]);
        EventLog::record('info', 'update', 'Profil diubah');

        return back()->with('success', __('Profil disimpan.'));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'max:72', 'different:current_password', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);
        $user = $request->user();
        $user->update(['password' => $data['password']]);
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        EventLog::record('warning', 'update', 'Password diubah');

        return back()->with('success', __('Password diubah.'));
    }
}
