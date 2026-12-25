<x-layouts.app :title="$purchase->code">
    <x-slot:actions>
        <a class="btn" href="{{ route('purchases.index', ['status' => $purchase->status]) }}">{{ __('Kembali ke daftar') }}</a>
        @if ($purchase->isPending() && auth()->user()->canAccess('purchases', 'update'))
            <a class="btn" href="{{ route('purchases.edit', $purchase) }}">{{ __('Edit') }}</a>
            <x-delete method="post" :action="route('purchases.cancel', $purchase)" :confirm="__('Batalkan pembelian ini?')" :label="__('Batalkan')" class="min-h-10" />
            <form method="post" action="{{ route('purchases.receive', $purchase) }}">@csrf<button class="btn btn-go">{{ __('Terima barang') }}</button></form>
        @endif
        @if ($purchase->status !== 'received' && auth()->user()->canAccess('purchases', 'delete'))<x-delete :action="route('purchases.destroy', $purchase)" :confirm="__('Hapus pembelian ini?')" class="min-h-10" />@endif
    </x-slot:actions>
    <section class="panel grid gap-4">
        <dl class="grid gap-4 sm:grid-cols-4">
            <div><dt class="text-steel text-sm">{{ __('Vendor') }}</dt><dd class="font-semibold">{{ $purchase->vendor_name }}</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Status') }}</dt><dd class="font-semibold">{{ __(\App\Models\Purchase::STATUSES[$purchase->status]) }}</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Tanggal') }}</dt><dd>{{ $purchase->created_at->translatedFormat('j M Y H:i') }}</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Bukti nota') }}</dt><dd>@if ($purchase->receipt)<a class="underline" target="_blank" href="{{ \App\Services\UploadService::url($purchase->receipt) }}">{{ __('Lihat file') }}</a>@else - @endif</dd></div>
        </dl>
        @if ($purchase->note)<p class="whitespace-pre-line">{{ $purchase->note }}</p>@endif
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Nama barang') }}</th><th class="num">{{ __('Qty') }}</th><th class="num">{{ __('Harga beli satuan') }}</th><th class="num">{{ __('Total') }}</th></tr></thead>
            <tbody>@foreach ($purchase->items as $item)<tr><td>{{ $item->name }}</td><td class="num">{{ $item->quantity }} {{ $item->unit }}</td><td class="num">@rp($item->price)</td><td class="num">@rp($item->total)</td></tr>@endforeach</tbody>
        </table></div>
        <div class="grid justify-end gap-1 text-right"><p>{{ __('Subtotal') }}: @rp($purchase->subtotal)</p><p>PPN: @rp($purchase->tax)</p><p class="tag text-2xl font-semibold">{{ __('Total') }} @rp($purchase->total)</p></div>
    </section>
</x-layouts.app>
