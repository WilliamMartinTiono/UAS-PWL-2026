<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\EventLog;
use App\Models\Product;
use App\Services\UploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The "Nama Barang" master list. It edits the same products as the warehouse, limited to code, name and category.
 */
class ProductNameController extends Controller
{
    public function index(Request $request): View
    {
        return view('master.product-names', [
            'products' => Product::query()->with('category')->search($request->string('q')->toString())
                ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'nextCode' => Product::nextCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[\x21-\x7E]+$/', 'unique:products', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ]);
        $product = Product::create([...$data, 'barcode' => $data['code']]);
        EventLog::record('info', 'create', "Nama barang {$product->name} ditambah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[\x21-\x7E]+$/', Rule::unique('products')->ignore($product), Rule::unique('products', 'barcode')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ]));
        EventLog::record('info', 'update', "Nama barang {$product->name} diubah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function destroy(Product $product, UploadService $uploads): RedirectResponse
    {
        if ($product->stock > 0) {
            return back()->withErrors(['product' => __('Barang masih punya stok. Kosongkan stok di Manajemen Gudang dulu.')]);
        }

        $product->delete();
        $uploads->delete($product->photo);
        EventLog::record('warning', 'delete', "Barang {$product->name} dihapus");

        return back()->with('success', __('Data dihapus.'));
    }
}
