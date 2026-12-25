<x-layouts.app :title="__('Point of Sale')">
    <x-slot:actions>
        @if (auth()->user()->canAccess('sales'))<a class="btn" href="{{ route('sales.index') }}">{{ __('Riwayat') }}</a>@endif
        @if ($shift)<button class="btn" data-open="close-shift">{{ __('Closing kasir') }}</button>@endif
        <a class="btn" href="{{ route('dashboard') }}">{{ __('Exit') }}</a>
    </x-slot:actions>
    @if (! $shift)
        <section class="panel grid max-w-lg gap-4">
            <h2 class="text-xl font-semibold">{{ __('Kasir belum dibuka') }}</h2>
            @if (auth()->user()->canAccess('pos', 'create'))
                <p>{{ __('Hitung uang tunai di laci, lalu buka kasir untuk mulai berjualan.') }}</p>
                <form method="post" action="{{ route('pos.open') }}" class="grid gap-4">@csrf
                    <x-field :label="__('Kas awal')" name="opening_cash" type="number" min="0" value="0" required />
                    <button class="btn btn-go">{{ __('Open kasir') }}</button>
                </form>
            @else
                <p>{{ __('Kamu belum punya hak akses untuk membuka kasir.') }}</p>
            @endif
        </section>
    @else
        @php
            $strings = [
                'stock' => __('Stok'), 'remove' => __('Hapus'), 'quantity' => __('Jumlah'), 'less' => __('Kurangi'), 'more' => __('Tambah'), 'notFound' => __('Barang tidak ditemukan.'),
                'outOfStock' => __('Stok barang ini habis.'), 'maxStock' => __('Jumlah melebihi stok.'), 'noPrice' => __('Harga jual barang ini belum diisi.'),
                'failed' => __('Penjualan gagal disimpan. Periksa koneksi, lalu coba lagi.'), 'camera' => __('Kamera tidak bisa dibuka. Izinkan akses kamera di browser, atau ketik barcode.'),
            ];
        @endphp
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]" data-pos data-products-url="{{ route('pos.products') }}" data-store-url="{{ route('pos.store') }}" data-tax-rate="{{ $taxRate }}" data-strings="{{ json_encode($strings) }}">
            <section class="panel grid gap-4">
                <div class="flex flex-wrap items-end gap-2">
                    <label class="grid min-w-48 flex-1 gap-1 text-sm font-semibold">{{ __('Barcode') }}<input data-barcode class="input font-normal" autocomplete="off" placeholder="{{ __('Scan atau ketik, lalu Enter') }}" autofocus></label>
                    <button type="button" class="btn" data-scan>{{ __('Scan kamera') }}</button>
                    <button type="button" class="btn btn-main" data-add-item>{{ __('Add item') }}</button>
                </div>
                <p class="text-stop hidden" role="alert" data-message></p>
                <div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>{{ __('Barang') }}</th><th class="num">{{ __('Harga') }}</th><th>{{ __('Jumlah') }}</th><th class="num">{{ __('Total') }}</th><th></th></tr></thead>
                    <tbody data-cart></tbody>
                </table></div>
                <x-empty data-cart-empty>{{ __('Keranjang kosong. Scan barcode atau tekan Add item.') }}</x-empty>
            </section>
            <section class="panel grid gap-4 xl:sticky xl:top-20">
                <div class="flex justify-between"><span>{{ __('Subtotal') }}</span><span class="tabular-nums" data-subtotal></span></div>
                <label class="flex items-center justify-between gap-4">{{ __('Diskon') }} (Rp)<input type="number" min="0" value="0" class="input w-36 text-right" data-discount></label>
                <div class="flex justify-between"><span>{{ __('Pajak') }} {{ $taxRate }}%</span><span class="tabular-nums" data-tax></span></div>
                <div class="tag"><p class="text-sm">{{ __('Total') }}</p><p class="text-4xl font-semibold" data-total></p></div>
                <label class="grid gap-1 font-semibold">{{ __('Pembayaran') }}<select class="input font-normal" data-method>@foreach (\App\Models\Sale::METHODS as $key => $label)<option value="{{ $key }}">{{ __($label) }}</option>@endforeach</select></label>
                <div class="grid gap-3" data-cash-fields>
                    <label class="grid gap-1 font-semibold">{{ __('Uang diterima') }}<input type="number" min="0" class="input text-right font-normal" data-paid></label>
                    <div class="grid grid-cols-3 gap-2"><button type="button" class="btn px-2" data-cash="exact">{{ __('Uang pas') }}</button>@foreach ([50000, 100000] as $cash)<button type="button" class="btn px-2" data-cash="{{ $cash }}">@rp($cash)</button>@endforeach</div>
                    <div class="flex justify-between"><span>{{ __('Kembali') }}</span><span class="font-semibold tabular-nums" data-change></span></div>
                </div>
                @if (auth()->user()->canAccess('pos', 'create'))<button type="button" class="btn btn-go min-h-13 text-base" data-pay disabled>{{ __('Bayar') }}</button>@endif
            </section>
            <dialog data-item-dialog class="w-[min(94vw,56rem)]">
                <div class="grid gap-4 p-5">
                    <div class="flex items-end gap-2"><label class="grid flex-1 gap-1 text-sm font-semibold">{{ __('Cari barang') }}<input type="search" class="input font-normal" data-item-search placeholder="{{ __('Nama, kode, atau barcode') }}"></label><button type="button" class="btn" data-close>{{ __('Selesai') }}</button></div>
                    <div class="grid max-h-[60vh] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3 md:grid-cols-4" data-item-list></div>
                </div>
            </dialog>
            <dialog data-scan-dialog>
                <div class="grid gap-3 p-4"><video playsinline muted class="bg-rack w-full rounded-lg"></video><p>{{ __('Arahkan garis barcode mendatar ke tengah kamera.') }}</p><button type="button" class="btn" data-close>{{ __('Tutup') }}</button></div>
            </dialog>
        </div>
        <x-modal id="close-shift" :title="__('Closing kasir')" :action="route('pos.close')" :submit="__('Tutup kasir')">
            <dl class="grid grid-cols-2 gap-2"><dt>{{ __('Dibuka') }}</dt><dd class="text-right">{{ $shift->opened_at->translatedFormat('j M Y H:i') }}</dd><dt>{{ __('Kas awal') }}</dt><dd class="text-right">@rp($shift->opening_cash)</dd><dt>{{ __('Kas seharusnya') }}</dt><dd class="text-right font-semibold">@rp($cashInDrawer)</dd></dl>
            <x-field :label="__('Uang tunai di laci')" name="closing_cash" type="number" min="0" required />
        </x-modal>
    @endif
</x-layouts.app>
