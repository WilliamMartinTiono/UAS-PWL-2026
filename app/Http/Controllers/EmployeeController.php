<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EventLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Employee master data. Rows appear here once the account has been activated.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        return view('master.employees', [
            'employees' => Employee::query()->with('user')
                ->whereHas('user', fn ($q) => $q->where('status', '!=', 'pending')
                    ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%")))
                ->orderBy('code')->paginate(15)->withQueryString(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validate([
            'position' => ['required', 'string', 'max:100'],
            'hired_at' => ['required', 'date'],
        ]));
        EventLog::record('info', 'update', "Data karyawan {$employee->code} diubah");

        return back()->with('success', __('Data disimpan.'));
    }
}
