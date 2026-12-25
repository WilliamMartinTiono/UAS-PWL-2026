<x-layouts.app :title="__('Struk :number', ['number' => $sale->number])">
    <x-slot:actions>
        <a class="btn" href="{{ $fromPos ? route('pos.index') : route('sales.index') }}">{{ $fromPos ? __('Transaksi baru') : __('Kembali ke daftar') }}</a>
        <button class="btn" data-share>{{ __('Bagikan') }}</button>
        <button class="btn" data-bluetooth data-unsupported="{{ __('Browser ini tidak mendukung printer Bluetooth. Pakai Chrome atau Edge.') }}" data-failed="{{ __('Gagal mencetak ke printer Bluetooth. Pastikan printer menyala dan mendukung Bluetooth LE.') }}">{{ __('Printer Bluetooth') }}</button>
        <button class="btn btn-main" data-print>{{ __('Cetak') }}</button>
        @if (! $fromPos && auth()->user()->canAccess('sales', 'delete'))<x-delete :action="route('sales.destroy', $sale)" :confirm="__('Hapus transaksi ini? Stok barang akan dikembalikan.')" class="min-h-10" />@endif
    </x-slot:actions>
    <p class="hidden" role="status" data-receipt-message data-copied="{{ __('Isi struk disalin. Tempel di aplikasi mana pun untuk membagikannya.') }}"></p>
    <section class="panel print-plain mx-auto w-full max-w-sm text-sm">
        <div class="grid justify-items-center text-center">
            @if ($settings['company_logo'])<img src="{{ \App\Services\UploadService::url($settings['company_logo']) }}" alt="" class="mb-2 max-h-16">@endif
            <strong class="font-sign text-lg">{{ $settings['company_name'] }}</strong><span class="whitespace-pre-line">{{ $settings['company_address'] }}</span><span>{{ $settings['company_phone'] }}</span>
        </div>
        <dl class="border-line my-3 grid grid-cols-2 border-y border-dashed py-2 [&>dd]:text-right">
            <dt>{{ __('No. struk') }}</dt><dd>{{ $sale->number }}</dd><dt>{{ __('Tanggal') }}</dt><dd>{{ $sale->created_at->format('d/m/Y H:i') }}</dd><dt>{{ __('Kasir') }}</dt><dd>{{ $sale->cashier_name }}</dd><dt>{{ __('Pembayaran') }}</dt><dd>{{ __(\App\Models\Sale::METHODS[$sale->payment_method]) }}</dd>
        </dl>
        @foreach ($sale->items as $item)<div class="mb-1.5"><p>{{ $item->name }}</p><p class="flex justify-between"><span>{{ $item->quantity }} x @rp($item->price)</span><span>@rp($item->total)</span></p></div>@endforeach
        <dl class="border-line mt-3 grid grid-cols-2 border-t border-dashed pt-2 [&>dd]:text-right">
            <dt>{{ __('Subtotal') }}</dt><dd>@rp($sale->subtotal)</dd><dt>{{ __('Diskon') }}</dt><dd>@rp($sale->discount)</dd><dt>{{ __('Pajak') }} {{ (float) $sale->tax_rate }}%</dt><dd>@rp($sale->tax)</dd>
            <dt class="text-base font-bold">{{ __('Total') }}</dt><dd class="text-base font-bold">@rp($sale->total)</dd><dt>{{ __('Dibayar') }}</dt><dd>@rp($sale->paid)</dd><dt>{{ __('Kembali') }}</dt><dd>@rp($sale->change)</dd>
        </dl>
        <textarea hidden data-receipt-text>{{ \App\Support\ReceiptText::make($sale, $settings) }}</textarea>
    </section>
</x-layouts.app>
