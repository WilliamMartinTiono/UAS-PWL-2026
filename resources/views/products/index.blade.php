<x-layouts.app :title="__('Manajemen Gudang')">
    <x-slot:actions>
        <a class="btn" href="{{ route('products.history') }}">{{ __('Riwayat') }}</a>
        <a class="btn" href="{{ route('products.export') }}">{{ __('Unduh Excel') }}</a>
        @if (auth()->user()->canAccess('products', 'create'))
            @if (auth()->user()->canAccess('products', 'update'))<button class="btn" data-open="import">{{ __('Impor Excel') }}</button>@endif
            <a class="btn btn-main" href="{{ route('products.create') }}">{{ __('Tambah barang') }}</a>
        @endif
    </x-slot:actions>
    <form class="panel flex flex-wrap items-end gap-3">
        <x-search :placeholder="__('Nama, kode, atau barcode')" />
        <label class="grid gap-1 text-sm font-semibold">{{ __('Kategori') }}<select name="category" class="input font-normal"><option value="">{{ __('Semua') }}</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label class="grid gap-1 text-sm font-semibold">{{ __('Kondisi') }}<select name="filter" class="input font-normal"><option value="">{{ __('Semua') }}</option><option value="low" @selected(request('filter') === 'low')>{{ __('Stok menipis') }}</option><option value="expiring" @selected(request('filter') === 'expiring')>{{ __('Kadaluarsa') }}</option></select></label>
        <button class="btn btn-main">{{ __('Cari') }}</button>
    </form>
    <form id="labels" action="{{ route('products.labels') }}" target="_blank" class="flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-sm font-semibold">{{ __('Label per barang') }}<input type="number" name="copies" value="1" min="1" max="50" class="input w-32 font-normal"></label>
        <button class="btn" name="type" value="barcode">{{ __('Cetak barcode') }}</button>
        <button class="btn" name="type" value="qr">{{ __('Cetak QR') }}</button>
        <p class="text-steel pb-2 text-sm">{{ __('Centang barang yang labelnya mau dicetak.') }}</p>
    </form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th><input type="checkbox" data-check-all="ids[]" aria-label="{{ __('Pilih semua') }}"></th><th>{{ __('Gambar') }}</th><th>{{ __('Kode') }}</th><th>{{ __('Barcode') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Kategori') }}</th><th class="num">{{ __('Harga jual') }}</th><th class="num">{{ __('Stok') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                <tr>
                    <td><input type="checkbox" form="labels" name="ids[]" value="{{ $product->id }}" aria-label="{{ $product->name }}"></td>
                    <td><x-product-photo :product="$product" /></td>
                    <td>{{ $product->code }}</td><td>{{ $product->barcode }}</td>
                    <td class="min-w-40 font-semibold">{{ $product->name }}@if ($product->expires_at)<span class="text-steel block text-xs font-normal">{{ __('Kadaluarsa') }} {{ $product->expires_at->translatedFormat('j M Y') }}</span>@endif</td>
                    <td>{{ $product->category?->name ?? '-' }}</td><td class="num">@rp($product->sell_price)</td>
                    <td class="num {{ $product->min_stock > 0 && $product->stock <= $product->min_stock ? 'text-stop font-semibold' : '' }}">{{ $product->stock }} {{ $product->unit }}</td>
                    <td class="num">
                        @if (auth()->user()->canAccess('products', 'update'))<a class="btn btn-small" href="{{ route('products.edit', $product) }}">{{ __('Edit') }}</a>@endif
                        @if (auth()->user()->canAccess('products', 'delete'))<x-delete :action="route('products.destroy', $product)" :confirm="__('Hapus :name?', ['name' => $product->name])" />@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty>{{ __('Tidak ada barang yang cocok.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $products->links() }}
    <x-modal id="import" :title="__('Impor barang dari Excel')" :action="route('products.import')" :submit="__('Impor')">
        <p>{{ __('Pakai file dari Unduh Excel sebagai contoh. Barang dengan kode yang sama diperbarui, kode baru ditambahkan.') }}</p>
        <input type="file" name="file" accept=".xlsx" class="input" aria-label="{{ __('File Excel') }}" required>
    </x-modal>
</x-layouts.app>
