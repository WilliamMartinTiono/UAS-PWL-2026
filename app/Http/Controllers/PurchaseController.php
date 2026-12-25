<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\Exporter;
use App\Services\PurchaseImporter;
use App\Services\PurchaseService;
use App\Services\UploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases, private UploadService $uploads) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $status = array_key_exists($request->string('status')->toString(), Purchase::STATUSES) ? $request->string('status')->toString() : 'pending';

        return view('purchases.index', [
            'purchases' => Purchase::query()->withCount('items')->where('status', $status)
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('vendor_name', 'like', "%{$search}%")))
                ->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => Purchase::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Purchase(['code' => Purchase::nextCode()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $code = $request->string('code')->toString();

        // Two people can open the form with the same suggested number: the later one gets the next number.
        if (preg_match(Purchase::AUTO_CODE, $code) && Purchase::query()->where('code', $code)->exists()) {
            $request->merge(['code' => Purchase::nextCode()]);
        }

        $purchase = $this->save($request);
        EventLog::record('info', 'create', "Pembelian {$purchase->code} disimpan");

        return $this->finish($request, $purchase);
    }

    public function show(Purchase $purchase): View
    {
        return view('purchases.show', ['purchase' => $purchase->load('items')]);
    }

    public function edit(Purchase $purchase): View|RedirectResponse
    {
        return $purchase->isPending() ? $this->form($purchase->load('items')) : redirect()->route('purchases.show', $purchase);
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $purchase = $this->save($request, $purchase);
        EventLog::record('info', 'update', "Pembelian {$purchase->code} diubah");

        return $this->finish($request, $purchase);
    }

    public function receive(Purchase $purchase): RedirectResponse
    {
        $this->purchases->receive($purchase);
        EventLog::record('info', 'purchase', "Barang pembelian {$purchase->code} diterima");

        return redirect()->route('purchases.show', $purchase)->with('success', __('Barang diterima. Stok dan akuntansi sudah diperbarui.'));
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        $this->purchases->cancel($purchase);
        EventLog::record('warning', 'purchase', "Pembelian {$purchase->code} dibatalkan");

        return redirect()->route('purchases.index', ['status' => 'cancelled'])->with('success', __('Pembelian dibatalkan.'));
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        if ($purchase->status === 'received') {
            return back()->withErrors(['status' => __('Pembelian yang sudah diterima tidak bisa dihapus.')]);
        }

        $purchase->delete();
        $this->uploads->delete($purchase->receipt);
        EventLog::record('warning', 'delete', "Pembelian {$purchase->code} dihapus");

        return redirect()->route('purchases.index')->with('success', __('Data dihapus.'));
    }

    public function export(Exporter $exporter): Response
    {
        $rows = Purchase::query()->with('items')->latest('id')->get()->flatMap(fn (Purchase $p) => $p->items->map(fn ($item): array => [
            $p->code, $p->vendor_name, $p->note, $item->name, $item->quantity, $item->unit, $item->price, $p->ppn ? 'Ya' : 'Tidak',
        ]));

        return $exporter->download('xlsx', __('Data pembelian'), PurchaseImporter::HEADINGS, $rows);
    }

    public function import(Request $request, PurchaseImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:5120']]);
        $count = $importer->import($request->file('file')->getRealPath());
        EventLog::record('info', 'import', "Impor {$count} pembelian dari Excel");

        return back()->with('success', __(':count pembelian diimpor.', ['count' => $count]));
    }

    private function form(Purchase $purchase): View
    {
        return view('purchases.form', [
            'purchase' => $purchase,
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name'),
            'products' => Product::query()->orderBy('name')->get(['name', 'unit', 'buy_price']),
            'taxRate' => Setting::taxRate(),
        ]);
    }

    private function save(Request $request, ?Purchase $purchase = null): Purchase
    {
        $request->merge(['ppn' => $request->boolean('ppn')]);
        $rules = Purchase::rules();
        $rules['code'][] = Rule::unique('purchases')->ignore($purchase);
        $data = $request->validate([...$rules, 'receipt' => UploadService::DOCUMENT]);

        if ($purchase && ! $purchase->isPending()) {
            abort(409);
        }

        $data['receipt'] = $this->uploads->store($request->file('receipt'), 'purchases', $purchase?->receipt);

        return $this->purchases->save($data, $purchase);
    }

    private function finish(Request $request, Purchase $purchase): RedirectResponse
    {
        if ($request->input('action') === 'receive' && $request->user()->canAccess('purchases', 'update')) {
            return $this->receive($purchase);
        }

        return redirect()->route('purchases.index')->with('success', __('Pembelian :code disimpan.', ['code' => $purchase->code]));
    }
}
