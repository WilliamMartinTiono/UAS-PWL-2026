<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\EventLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Barcode;
use App\Services\Exporter;
use App\Services\ProductImporter;
use App\Services\StockService;
use App\Services\UploadService;
use App\Support\DateRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private UploadService $uploads, private StockService $stock) {}

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString();

        return view('products.index', [
            'products' => Product::query()->with('category')->search($request->string('q')->toString())
                ->when($filter === 'low', fn ($q) => $q->lowStock())
                ->when($filter === 'expiring', fn ($q) => $q->expiring())
                ->when($request->integer('category'), fn ($q, $id) => $q->where('category_id', $id))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['code' => Product::nextCode()]),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['photo'] = $this->uploads->store($request->file('photo'), 'products');

        $product = DB::transaction(function () use ($data): Product {
            $product = Product::create($data);
            $this->stock->move($product, (int) $data['stock'], 'initial');

            return $product;
        });
        EventLog::record('info', 'create', "Barang {$product->name} ditambah");

        return redirect()->route('products.index')->with('success', __('Barang ditambahkan.'));
    }

    public function edit(Product $product): View
    {
        return view('products.form', ['product' => $product, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        $previousPhoto = $product->photo;
        $data['photo'] = $this->uploads->store($request->file('photo'), 'products') ?? $previousPhoto;

        DB::transaction(function () use ($product, $data): void {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $locked->update($data);
            // Apply only the change made in the form, so sales recorded while it was open are kept.
            $this->stock->move($locked, (int) $data['stock'] - (int) ($data['original_stock'] ?? $locked->stock), 'adjustment');
        });

        if ($data['photo'] !== $previousPhoto) {
            $this->uploads->delete($previousPhoto);
        }

        EventLog::record('info', 'update', "Barang {$product->name} diubah");

        return redirect()->route('products.index')->with('success', __('Barang diperbarui.'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        $this->uploads->delete($product->photo);
        EventLog::record('warning', 'delete', "Barang {$product->name} dihapus");

        return back()->with('success', __('Barang dihapus.'));
    }

    public function history(Request $request): View
    {
        $range = DateRange::fromRequest($request);
        $search = $request->string('q')->toString();

        return view('products.history', [
            'movements' => $range->apply(StockMovement::query()->with('user'))
                ->when($search, fn ($q) => $q->where('product_name', 'like', "%{$search}%"))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function exportHistory(Request $request, Exporter $exporter): Response
    {
        $rows = DateRange::fromRequest($request)->apply(StockMovement::query()->with('user'))
            ->when($request->string('q')->toString(), fn ($q, $search) => $q->where('product_name', 'like', "%{$search}%"))
            ->latest('id')->get()
            ->map(fn (StockMovement $m): array => [
                $m->created_at->format('Y-m-d H:i'), $m->product_name, __(StockMovement::TYPES[$m->type]), $m->quantity, $m->balance, $m->note, $m->user?->name,
            ]);

        return $exporter->download('xlsx', __('Riwayat stok'), [__('Tanggal'), __('Nama barang'), __('Jenis'), __('Jumlah'), __('Stok akhir'), __('Catatan'), __('Pengguna')], $rows);
    }

    public function export(Exporter $exporter): Response
    {
        $rows = Product::query()->with('category')->orderBy('code')->get()->map(fn (Product $p): array => [
            $p->code, $p->barcode, $p->name, $p->category?->name, $p->unit, $p->sell_price, $p->stock, $p->min_stock, $p->expires_at?->format('Y-m-d'),
        ]);

        return $exporter->download('xlsx', __('Data barang'), ProductImporter::HEADINGS, $rows);
    }

    public function import(Request $request, ProductImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:5120']]);
        $count = $importer->import($request->file('file')->getRealPath());
        EventLog::record('info', 'import', "Impor {$count} barang dari Excel");

        return back()->with('success', __(':count barang diimpor.', ['count' => $count]));
    }

    public function labels(Request $request, Barcode $barcode): View
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
            'copies' => ['nullable', 'integer', 'between:1,50'],
            'type' => ['nullable', Rule::in(['barcode', 'qr'])],
        ]);
        $type = $data['type'] ?? 'barcode';

        return view('products.labels', [
            'labels' => Product::query()->whereKey($data['ids'])->orderBy('name')->get()->map(fn (Product $p): array => [
                'product' => $p,
                'svg' => $type === 'qr' ? $barcode->qrSvg($p->barcode) : $barcode->code128Svg($p->barcode),
            ]),
            'type' => $type,
            'copies' => (int) ($data['copies'] ?? 1),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge(['barcode' => $request->input('barcode') ?: $request->input('code')]);

        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[\x21-\x7E]+$/', Rule::unique('products')->ignore($product), Rule::unique('products', 'barcode')->ignore($product)],
            'barcode' => ['required', 'string', 'max:50', 'regex:/^[\x21-\x7E]+$/', Rule::unique('products')->ignore($product), Rule::unique('products', 'code')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:30'],
            'sell_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'original_stock' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'expires_at' => ['nullable', 'date'],
            'photo' => UploadService::DOCUMENT,
        ]);
    }
}
