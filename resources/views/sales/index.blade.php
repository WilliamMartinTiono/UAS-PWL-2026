<x-layouts.app :title="__('Riwayat Transaksi')">
    <x-slot:actions>
        <a class="btn" href="{{ route('sales.export', [...request()->only('q', 'from', 'to'), 'format' => 'pdf']) }}">{{ __('Unduh PDF') }}</a>
        <a class="btn" href="{{ route('sales.export', [...request()->only('q', 'from', 'to'), 'format' => 'xlsx']) }}">{{ __('Unduh Excel') }}</a>
    </x-slot:actions>
    <form class="panel flex flex-wrap items-end gap-3"><x-search :placeholder="__('No. struk, kasir, atau barang')" /><x-date-range /><button class="btn btn-main">{{ __('Cari') }}</button></form>
    <p>{{ __(':count transaksi, total', ['count' => $sales->total()]) }} <strong>@rp($total)</strong></p>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('No. struk') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Kasir') }}</th><th>{{ __('Pembayaran') }}</th><th class="num">{{ __('Pajak') }}</th><th class="num">{{ __('Total') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($sales as $sale)
                <tr><td><a class="font-semibold underline" href="{{ route('sales.show', $sale) }}">{{ $sale->number }}</a></td><td class="whitespace-nowrap">{{ $sale->created_at->translatedFormat('j M Y H:i') }}</td><td>{{ $sale->cashier_name }}</td><td>{{ __(\App\Models\Sale::METHODS[$sale->payment_method]) }}</td><td class="num">@rp($sale->tax)</td><td class="num font-semibold">@rp($sale->total)</td>
                    <td class="num"><a class="btn btn-small" href="{{ route('sales.show', $sale) }}">{{ __('Lihat struk') }}</a></td></tr>
            @empty
                <tr><td colspan="7"><x-empty>{{ __('Belum ada transaksi yang cocok.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $sales->links() }}
</x-layouts.app>
