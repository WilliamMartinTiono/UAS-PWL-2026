<x-layouts.app :title="__('Riwayat stok')">
    <x-slot:actions><a class="btn" href="{{ route('products.index') }}">{{ __('Kembali ke gudang') }}</a><a class="btn btn-main" href="{{ route('products.history.export', request()->only('q', 'from', 'to')) }}">{{ __('Unduh Excel') }}</a></x-slot:actions>
    <form class="panel flex flex-wrap items-end gap-3"><x-search :placeholder="__('Nama barang')" /><x-date-range /><button class="btn btn-main">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Nama barang') }}</th><th>{{ __('Jenis') }}</th><th class="num">{{ __('Jumlah') }}</th><th class="num">{{ __('Stok akhir') }}</th><th>{{ __('Catatan') }}</th><th>{{ __('Pengguna') }}</th></tr></thead>
            <tbody>
            @forelse ($movements as $movement)
                <tr><td class="whitespace-nowrap">{{ $movement->created_at->translatedFormat('j M Y H:i') }}</td><td class="font-semibold">{{ $movement->product_name }}</td><td>{{ __(\App\Models\StockMovement::TYPES[$movement->type]) }}</td><td class="num {{ $movement->quantity < 0 ? 'text-stop' : 'text-go' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td><td class="num">{{ $movement->balance }}</td><td>{{ $movement->note }}</td><td>{{ $movement->user?->name ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="7"><x-empty>{{ __('Belum ada pergerakan stok.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $movements->links() }}
</x-layouts.app>
