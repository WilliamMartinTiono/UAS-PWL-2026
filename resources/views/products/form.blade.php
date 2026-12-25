<x-layouts.app :title="$product->exists ? __('Edit barang') : __('Tambah barang')">
    <form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="panel grid max-w-4xl gap-5 md:grid-cols-2">
        @csrf @if ($product->exists) @method('put') <input type="hidden" name="original_stock" value="{{ old('original_stock', $product->stock) }}"> @endif
        <x-field :label="__('Kode produk')" name="code" :value="$product->code" required />
        <x-field :label="__('Barcode')" name="barcode" :value="$product->barcode" :hint="__('Kosongkan untuk memakai kode produk.')" />
        <x-field :label="__('Nama barang')" name="name" :value="$product->name" required />
        <x-field :label="__('Harga jual')" name="sell_price" type="number" min="0" :value="$product->sell_price" required />
        <x-field :label="__('Stok')" name="stock" type="number" min="0" :value="$product->stock" required />
        <x-field :label="__('Batas stok menipis')" name="min_stock" type="number" min="0" :value="$product->min_stock" :hint="__('Muncul di beranda saat stok sampai batas ini. 0 berarti tanpa pengingat.')" required />
        <x-field :label="__('Kategori')" name="category_id" type="select"><option value="">{{ __('Tanpa kategori') }}</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</x-field>
        <x-field :label="__('Satuan')" name="unit" :value="$product->unit" list="units" required />
        <datalist id="units"><option>pcs</option><option>box</option><option>pak</option><option>kg</option><option>liter</option><option>lusin</option></datalist>
        <x-field :label="__('Tanggal kadaluarsa')" name="expires_at" type="date" :value="$product->expires_at?->format('Y-m-d')" />
        <x-upload :label="__('Foto barang')" name="photo" :current="$product->photo" />
        <div class="flex gap-2 md:col-span-2"><button class="btn btn-main">{{ __('Simpan barang') }}</button><a class="btn" href="{{ route('products.index') }}">{{ __('Batal') }}</a></div>
    </form>
</x-layouts.app>
