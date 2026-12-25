<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\EventLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use App\Services\UploadService;
use App\Support\Rupiah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $shift = CashShift::openFor($request->user());

        return view('pos.index', [
            'shift' => $shift,
            'cashInDrawer' => $shift?->cashInDrawer(),
            'taxRate' => Setting::read('pos_tax_enabled') === '1' ? Setting::taxRate() : 0,
        ]);
    }

    /**
     * Product search for the item picker, or an exact match when a barcode is scanned.
     */
    public function products(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'barcode' => ['nullable', 'string', 'max:50']]);

        $products = Product::query()
            ->when(
                $data['barcode'] ?? null,
                fn ($q, $code) => $q->where(fn ($q) => $q->where('barcode', $code)->orWhere('code', $code)),
                fn ($q) => $q->search($data['q'] ?? null),
            )
            ->orderBy('name')->orderBy('id')->limit(40)->get();

        return response()->json($products->map(fn (Product $p): array => [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'price' => $p->sell_price,
            'stock' => $p->stock,
            'unit' => $p->unit,
            'photo' => $p->photo && ! str_ends_with($p->photo, '.pdf') ? UploadService::url($p->photo) : null,
        ]));
    }

    public function store(Request $request, SaleService $sales): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'payment_method' => ['required', Rule::in(array_keys(Sale::METHODS))],
            'paid' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $sale = $sales->checkout($request->user(), $data);
        EventLog::record('info', 'sale', "Penjualan {$sale->number} ".Rupiah::format($sale->total));

        return response()->json(['number' => $sale->number, 'change' => $sale->change, 'receipt' => route('pos.receipt', $sale)], 201);
    }

    /**
     * A cashier can always print the receipts of their own sales.
     */
    public function receipt(Request $request, Sale $sale): View
    {
        abort_unless($sale->user_id === $request->user()->id || $request->user()->canAccess('sales'), 403);

        return view('sales.show', ['sale' => $sale->load('items'), 'settings' => Setting::values(), 'fromPos' => true]);
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate(['opening_cash' => ['required', 'integer', 'min:0', 'max:999999999999']]);

        if (CashShift::openFor($request->user())) {
            throw ValidationException::withMessages(['opening_cash' => __('Kasir sudah dibuka.')]);
        }

        CashShift::create([...$data, 'user_id' => $request->user()->id, 'opened_at' => now()]);
        EventLog::record('info', 'shift', 'Kasir dibuka dengan kas '.Rupiah::format($data['opening_cash']));

        return redirect()->route('pos.index')->with('success', __('Kasir dibuka.'));
    }

    public function close(Request $request): RedirectResponse
    {
        $data = $request->validate(['closing_cash' => ['required', 'integer', 'min:0', 'max:999999999999']]);
        $shift = CashShift::openFor($request->user());
        abort_unless($shift !== null, 404);

        $expected = $shift->cashInDrawer();
        $difference = $data['closing_cash'] - $expected;
        $shift->update([...$data, 'expected_cash' => $expected, 'closed_at' => now()]);
        EventLog::record($difference === 0 ? 'info' : 'warning', 'shift', 'Kasir ditutup, selisih kas '.Rupiah::format($difference));

        return redirect()->route('pos.index')->with('success', __('Kasir ditutup. Selisih kas: :amount', ['amount' => Rupiah::format($difference)]));
    }
}
