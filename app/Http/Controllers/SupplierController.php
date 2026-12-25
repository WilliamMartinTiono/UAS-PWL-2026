<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        return view('master.suppliers', [
            'suppliers' => Supplier::query()
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
                ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::create($this->validated($request));
        EventLog::record('info', 'create', "Supplier {$supplier->name} ditambah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));
        EventLog::record('info', 'update', "Supplier {$supplier->name} diubah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();
        EventLog::record('warning', 'delete', "Supplier {$supplier->name} dihapus");

        return back()->with('success', __('Data dihapus.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('suppliers')->ignore($supplier)],
            'name' => ['required', 'string', 'max:255'],
            'registered_at' => ['required', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ]);
    }
}
