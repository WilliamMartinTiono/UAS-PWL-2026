@php
    $user = auth()->user();
    $greeting = match (true) {
        now()->hour < 11 => __('Selamat pagi'), now()->hour < 15 => __('Selamat siang'), now()->hour < 18 => __('Selamat sore'), default => __('Selamat malam'),
    };
    $shortcuts = array_filter([
        ['pos.index', __('Point of Sale'), 'pos', $user->canAccess('pos')],
        ['purchases.create', __('Input pembelian'), 'cart', $user->canAccess('purchases', 'create')],
        ['products.create', __('Tambah barang'), 'box', $user->canAccess('products', 'create')],
        ['reports.index', __('Laporan Keuangan'), 'chart', $user->canAccess('reports')],
    ], fn (array $shortcut): bool => $shortcut[3]);
@endphp
<x-layouts.app :title="__('Beranda')">
    <section class="tag flex flex-wrap items-end justify-between gap-x-12 gap-y-8 rounded-2xl p-6 lg:p-8">
        <div class="grid gap-8">
            <div class="flex items-center gap-4">
                <x-avatar :user="$user" class="size-14 text-2xl" />
                <div><h2 class="text-xl font-semibold">{{ $greeting }}, {{ $user->name }}</h2><p class="font-sans text-sm text-white/70">{{ $user->email }}</p></div>
            </div>
            @if ($week !== null)
                <div class="flex flex-wrap items-end gap-x-12 gap-y-5">
                    <div><p class="text-sm text-white/70">{{ __('Penjualan hari ini') }}</p><p class="text-5xl font-semibold">@rp($salesTotal)</p></div>
                    <div><p class="text-sm text-white/70">{{ __('Transaksi hari ini') }}</p><p class="text-2xl font-semibold">{{ __(':count nota', ['count' => $salesCount]) }}</p></div>
                </div>
            @endif
        </div>
        @if ($week !== null)
            <figure class="grid gap-2">
                <figcaption class="text-sm text-white/70">{{ __('7 hari terakhir') }}</figcaption>
                <ol class="flex items-end gap-2.5">
                    @foreach ($week as $day)
                        <li class="grid w-8 justify-items-center gap-1.5 text-xs" title="{{ $day['label'] }}: {{ \App\Support\Rupiah::format($day['total']) }}">
                            <span class="flex h-24 w-full items-end"><span class="w-full rounded-t {{ $loop->last ? 'bg-tag' : 'bg-white/35' }}" style="height: max(2px, {{ round($day['total'] / max(1, $week->max('total')) * 100, 1) }}%)"></span></span>
                            <span aria-hidden="true" class="{{ $loop->last ? 'font-semibold' : 'text-white/70' }}">{{ $day['short'] }}</span>
                            <span class="sr-only">{{ $day['label'] }}: {{ \App\Support\Rupiah::format($day['total']) }}</span>
                        </li>
                    @endforeach
                </ol>
            </figure>
        @endif
    </section>
    @if ($shortcuts)
        <nav class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('Aksi cepat') }}">
            @foreach ($shortcuts as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="panel hover:border-series flex items-center gap-3 p-4 font-semibold transition-colors"><span class="bg-tag/25 grid size-10 shrink-0 place-items-center rounded-lg"><x-icon :name="$icon" /></span>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    @if ($lowStock !== null)
        <div class="grid grid-cols-[minmax(0,1fr)] gap-5 xl:grid-cols-2">
            <section class="panel">
                <div class="flex items-baseline justify-between gap-3"><h2 class="text-xl font-semibold">{{ __('Barang akan habis') }}</h2><a class="text-sm underline" href="{{ route('products.index', ['filter' => 'low']) }}">{{ __('Lihat semua') }}</a></div>
                @forelse ($lowStock as $product)
                    <div class="border-line/60 flex justify-between gap-4 border-b py-2.5 last:border-0"><span>{{ $product->name }}</span><span class="text-stop font-semibold whitespace-nowrap">{{ __('Sisa :stock :unit', ['stock' => $product->stock, 'unit' => $product->unit]) }}</span></div>
                @empty
                    <x-empty>{{ __('Semua stok masih di atas batas.') }}</x-empty>
                @endforelse
            </section>
            <section class="panel">
                <div class="flex items-baseline justify-between gap-3"><h2 class="text-xl font-semibold">{{ __('Barang kadaluarsa') }}</h2><a class="text-sm underline" href="{{ route('products.index', ['filter' => 'expiring']) }}">{{ __('Lihat semua') }}</a></div>
                @forelse ($expiring as $product)
                    <div class="border-line/60 flex justify-between gap-4 border-b py-2.5 last:border-0"><span>{{ $product->name }}</span><span class="font-semibold whitespace-nowrap {{ $product->expires_at->lt(today()) ? 'text-stop' : '' }}">{{ $product->expires_at->lt(today()) ? __('Lewat') : __('Sampai') }} {{ $product->expires_at->translatedFormat('j M Y') }}</span></div>
                @empty
                    <x-empty>{{ __('Tidak ada barang yang kadaluarsa dalam 30 hari.') }}</x-empty>
                @endforelse
            </section>
        </div>
    @endif
    @if ($logs !== null)
        <section class="panel">
            <div class="flex items-baseline justify-between gap-3"><h2 class="text-xl font-semibold">{{ __('Log Events') }}</h2><a class="text-sm underline" href="{{ route('logs.index') }}">{{ __('Lihat semua') }}</a></div>
            <div class="overflow-x-auto"><x-log-table :logs="$logs" /></div>
        </section>
    @endif
</x-layouts.app>
