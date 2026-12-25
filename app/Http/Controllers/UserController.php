<?php

namespace App\Http\Controllers;

use App\Mail\NoticeMail;
use App\Models\Employee;
use App\Models\EventLog;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Employee IDs, the accounts registered with them, and their access rights. Administrators only.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        return view('users.index', [
            'employees' => Employee::query()->with('user')
                ->when($status === 'empty', fn ($q) => $q->doesntHave('user'))
                ->when(in_array($status, ['pending', 'active', 'suspended'], true), fn ($q) => $q->whereRelation('user', 'status', $status))
                ->when($search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'pendingCount' => User::query()->where('status', 'pending')->count(),
        ]);
    }

    public function create(): View
    {
        $next = (int) Employee::query()->max('id') + 1;

        while (Employee::query()->where('code', $code = sprintf('KRY-%04d', $next))->exists()) {
            $next++;
        }

        return view('users.form', ['employee' => new Employee(['code' => $code, 'permissions' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash:ascii', 'unique:employees'],
            'position' => ['nullable', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
        ]);
        $employee = Employee::create([...$data, 'permissions' => Modules::sanitize($data['permissions'] ?? [])]);
        EventLog::record('info', 'create', "ID karyawan {$employee->code} dibuat");

        return redirect()->route('users.index')->with('success', __('ID karyawan :code dibuat. Berikan ID ini ke karyawan untuk mendaftar.', ['code' => $employee->code]));
    }

    public function edit(Employee $employee): View
    {
        $this->protectAdmin($employee);

        return view('users.form', ['employee' => $employee->load('user')]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->protectAdmin($employee);
        $data = $request->validate(['position' => ['nullable', 'string', 'max:100'], 'permissions' => ['nullable', 'array']]);
        $employee->update([...$data, 'permissions' => Modules::sanitize($data['permissions'] ?? [])]);
        EventLog::record('info', 'update', "Hak akses {$employee->code} diubah");

        return redirect()->route('users.index')->with('success', __('Hak akses disimpan.'));
    }

    /**
     * Approve a pending account, suspend an active one, or reactivate a suspended one.
     */
    public function status(Request $request, Employee $employee): RedirectResponse
    {
        $this->protectAdmin($employee);
        $data = $request->validate(['status' => ['required', 'in:active,suspended']]);
        $user = $employee->user()->firstOrFail();
        $wasPending = $user->status === 'pending';

        DB::transaction(function () use ($user, $employee, $data, $wasPending): void {
            $user->forceFill(['status' => $data['status']])->save();

            if ($wasPending && $data['status'] === 'active') {
                $employee->update(['hired_at' => $employee->hired_at ?? today()]);
            }

            if ($data['status'] === 'suspended') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        if ($wasPending && $data['status'] === 'active') {
            NoticeMail::deliver($user->email, new NoticeMail(
                __('Akun kamu sudah aktif'),
                [__('Admin sudah menyetujui akun :username. Kamu bisa login sekarang.', ['username' => $user->username])],
                url: route('login'),
                button: __('Login'),
            ));
        }

        EventLog::record('info', 'account', "Status akun {$user->username} menjadi {$data['status']}");

        return back()->with('success', __('Status akun diperbarui.'));
    }

    /**
     * Reject a pending registration. The account is removed so the employee ID and email can be used again.
     */
    public function reject(Employee $employee): RedirectResponse
    {
        $user = $employee->user()->where('status', 'pending')->firstOrFail();
        $user->delete();
        NoticeMail::deliver($user->email, new NoticeMail(
            __('Pendaftaran akun ditolak'),
            [__('Admin belum menyetujui pendaftaran akun :username. Hubungi admin untuk informasi lebih lanjut.', ['username' => $user->username])],
        ));
        EventLog::record('warning', 'account', "Pendaftaran {$user->username} ditolak");

        return back()->with('success', __('Pendaftaran ditolak.'));
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $this->protectAdmin($employee);

        DB::transaction(function () use ($employee): void {
            if ($user = $employee->user) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->delete();
            }

            $employee->delete();
        });
        EventLog::record('warning', 'delete', "Akun dan ID karyawan {$employee->code} dihapus");

        return redirect()->route('users.index')->with('success', __('Data dihapus.'));
    }

    private function protectAdmin(Employee $employee): void
    {
        abort_if((bool) $employee->user?->isAdmin(), 403, __('Akun admin tidak bisa diubah dari sini.'));
    }
}
