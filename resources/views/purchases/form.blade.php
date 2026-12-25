@php $items = old('items', $purchase->exists ? $purchase->items->map->only('name', 'quantity', 'unit', 'price')->all() : [['name' => '', 'quantity' => 1, 'unit' => 'pcs', 'price' => '']]); @endphp
<x-layouts.app :title="$purchase->exists ? __('Edit pembelian') : __('Input pembelian')">
    <form method="post" enctype="multipart/form-data" action="{{ $purchase->exists ? route('purchases.update', $purchase) : route('purchases.store') }}" class="panel grid gap-5" data-purchase data-tax-rate="{{ $taxRate }}">
        @csrf @if ($purchase->exists) @method('put') @endif
        <div class="grid gap-5 md:grid-cols-2">
            <x-field :label="__('Kode transaksi')" name="code" :value="$purchase->code" required />
            <x-field :label="__('Nama vendor')" name="vendor_name" :value="$purchase->vendor_name" list="suppliers" required />
            <datalist id="suppliers">@foreach ($suppliers as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
            <x-upload :label="__('Foto bukti nota')" name="receipt" :current="$purchase->receipt" />
            <x-field :label="__('Catatan')" name="note" type="textarea" :value="$purchase->note" />
        </div>
        <datalist id="products">@foreach ($products as $product)<option value="{{ $product->name }}" data-unit="{{ $product->unit }}" data-price="{{ $product->buy_price }}"></option>@endforeach</datalist>
        <div class="overflow-x-auto">
            <table class="table min-w-3xl">
                <thead><tr><th class="w-2/5">{{ __('Nama barang') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Satuan') }}</th><th>{{ __('Harga beli satuan') }}</th><th class="num">{{ __('Total') }}</th><th></th></tr></thead>
                <tbody data-rows>@foreach (array_values($items) as $i => $item)<x-purchase-row :index="$i" :item="$item" />@endforeach</tbody>
            </table>
        </div>
        <template data-row-template><x-purchase-row index="__i__" :item="['name' => '', 'quantity' => 1, 'unit' => 'pcs', 'price' => '']" /></template>
        <div><button type="button" class="btn" data-add-row>{{ __('Tambah baris') }}</button></div>
        <p class="text-steel text-sm">{{ __('Barang yang belum ada di gudang dibuat otomatis saat pembelian diterima. Isi harga jualnya setelah itu.') }}</p>
        <div class="grid justify-end gap-2 text-right">
            <label class="flex items-center justify-end gap-2 font-semibold"><input type="checkbox" role="switch" name="ppn" value="1" class="accent-rack size-5" @checked(old('_token') ? old('ppn') : $purchase->ppn)> PPN {{ $taxRate }}%</label>
            <p>{{ __('Subtotal') }}: <span data-subtotal></span></p><p>PPN: <span data-tax></span></p>
            <p class="tag text-2xl font-semibold">{{ __('Total') }} <span data-total></span></p>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
            <a class="btn" href="{{ route('purchases.index') }}">{{ __('Batal') }}</a>
            <button class="btn btn-main" name="action" value="save">{{ __('Simpan') }}</button>
            @if (auth()->user()->canAccess('purchases', 'update'))<button class="btn btn-go" name="action" value="receive">{{ __('Terima barang') }}</button>@endif
        </div>
    </form>
</x-layouts.app>
