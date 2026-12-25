<x-layouts.app :title="__('Pembelian')">
    <x-slot:actions>
        <a class="btn" href="{{ route('purchases.export') }}">{{ __('Unduh Excel') }}</a>
        @if (auth()->user()->canAccess('purchases', 'create'))
            <button class="btn" data-open="import">{{ __('Impor Excel') }}</button>
            <a class="btn btn-main" href="{{ route('purchases.create') }}">{{ __('Input pembelian') }}</a>
        @endif
    </x-slot:actions>
    <nav class="tabs" aria-label="{{ __('Status') }}">
        @foreach (\App\Models\Purchase::STATUSES as $key => $label)
            <a href="{{ route('purchases.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ __($label) }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>
    <form class="flex items-end gap-3"><input type="hidden" name="status" value="{{ $status }}"><x-search :placeholder="__('Kode atau vendor')" /><button class="btn">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Kode transaksi') }}</th><th>{{ __('Vendor') }}</th><th>{{ __('Tanggal') }}</th><th class="num">{{ __('Jumlah barang') }}</th><th class="num">{{ __('Total') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($purchases as $purchase)
                <tr><td class="font-semibold">{{ $purchase->code }}</td><td>{{ $purchase->vendor_name }}</td><td class="whitespace-nowrap">{{ $purchase->created_at->translatedFormat('j M Y') }}</td><td class="num">{{ $purchase->items_count }}</td><td class="num">@rp($purchase->total)</td><td class="num"><a class="btn btn-small" href="{{ route('purchases.show', $purchase) }}">{{ __('Buka') }}</a></td></tr>
            @empty
                <tr><td colspan="6"><x-empty>{{ __('Tidak ada pembelian di status ini.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $purchases->links() }}
    <x-modal id="import" :title="__('Impor pembelian dari Excel')" :action="route('purchases.import')" :submit="__('Impor')">
        <p>{{ __('Pakai file dari Unduh Excel sebagai contoh. Baris dengan kode transaksi yang sama menjadi satu pembelian pending.') }}</p>
        <input type="file" name="file" accept=".xlsx" class="input" aria-label="{{ __('File Excel') }}" required>
    </x-modal>
</x-layouts.app>
