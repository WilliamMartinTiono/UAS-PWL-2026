<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\NoticeMail;
use App\Models\Employee;
use App\Models\EventLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:4', 'max:50', 'unique:users'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'employee_code' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $employee = Employee::query()->where('code', $data['employee_code'])->lockForUpdate()->first();

            if (! $employee || $employee->user()->exists()) {
                throw ValidationException::withMessages(['employee_code' => __('ID karyawan ini belum dibuat admin atau sudah dipakai. Minta admin membuatnya di Manajemen Pengguna, tombol Buat New User.')]);
            }

            $user = new User([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'employee_id' => $employee->id,
            ]);
            $user->forceFill(['role' => 'user', 'status' => 'pending'])->save();

            return $user;
        });

        EventLog::record('info', 'register', 'Pendaftaran akun baru, menunggu persetujuan', $user);

        foreach (User::query()->where('role', 'admin')->where('status', 'active')->pluck('email') as $email) {
            NoticeMail::deliver($email, new NoticeMail(
                __('Pendaftaran akun baru'),
                [
                    __('Ada akun baru yang menunggu persetujuan kamu.'),
                    __('Username').': '.$user->username,
                    __('Email').': '.$user->email,
                    __('ID karyawan').': '.$data['employee_code'],
                ],
                url: route('users.index', ['status' => 'pending']),
                button: __('Tinjau akun'),
            ));
        }

        return redirect()->route('login')->with('success', __('Pendaftaran terkirim. Kamu bisa login setelah admin menyetujui akun ini.'));
    }
}
