@php
    $query = ['from' => $range->from->format('Y-m-d'), 'to' => $range->to->format('Y-m-d')];
    $net = $summary->subtotal - $summary->discount;
    $presets = [__('Hari ini') => 0, __('7 hari') => 6, __('30 hari') => 29, __('90 hari') => 89];
@endphp
<x-layouts.app :title="__('Laporan Keuangan')">
    <x-slot:actions>
        <a class="btn" href="{{ route('reports.export', [...$query, 'format' => 'pdf']) }}">{{ __('Unduh PDF') }}</a>
        <a class="btn" href="{{ route('reports.export', [...$query, 'format' => 'xlsx']) }}">{{ __('Unduh Excel') }}</a>
    </x-slot:actions>
    <form class="panel flex flex-wrap items-end gap-3">
        @foreach ($presets as $label => $days)
            @php $preset = ['from' => today()->subDays($days)->format('Y-m-d'), 'to' => today()->format('Y-m-d')]; @endphp
            <a href="{{ route('reports.index', $preset) }}" class="btn {{ $preset === $query ? 'btn-main' : '' }}">{{ $label }}</a>
        @endforeach
        <x-date-range :from="$query['from']" :to="$query['to']" /><button class="btn btn-main">{{ __('Terapkan') }}</button>
    </form>
    <section class="panel grid gap-5">
        <h2 class="text-xl font-semibold">{{ __('Ringkasan penjualan') }}</h2>
        <div class="flex flex-wrap items-center gap-x-10 gap-y-5">
            <div class="tag"><p class="text-sm">{{ __('Total penjualan') }}</p><p class="text-3xl font-semibold">@rp($summary->total)</p></div>
            @foreach ([[__('Jumlah transaksi'), number_format($summary->sales_count, 0, ',', '.')], [__('Diskon'), \App\Support\Rupiah::format($summary->discount)], [__('Pajak'), \App\Support\Rupiah::format($summary->tax)], [__('Modal barang'), \App\Support\Rupiah::format($cost)], [__('Laba kotor'), \App\Support\Rupiah::format($net - $cost)]] as [$label, $value])
                <div><p class="text-steel text-sm">{{ $label }}</p><p class="font-sign text-xl font-semibold">{{ $value }}</p></div>
            @endforeach
        </div>
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="overflow-x-auto"><h3 class="font-semibold">{{ __('Barang terlaris') }}</h3><table class="table"><thead><tr><th>{{ __('Nama barang') }}</th><th class="num">{{ __('Terjual') }}</th><th class="num">{{ __('Total') }}</th></tr></thead><tbody>
                @forelse ($topProducts as $item)<tr><td>{{ $item->name }}</td><td class="num">{{ $item->quantity }}</td><td class="num">@rp($item->total)</td></tr>@empty<tr><td colspan="3"><x-empty>{{ __('Belum ada penjualan di rentang ini.') }}</x-empty></td></tr>@endforelse
            </tbody></table></div>
            <div class="overflow-x-auto"><h3 class="font-semibold">{{ __('Metode pembayaran') }}</h3><table class="table"><thead><tr><th>{{ __('Metode') }}</th><th class="num">{{ __('Transaksi') }}</th><th class="num">{{ __('Total') }}</th></tr></thead><tbody>
                @forelse ($methods as $method)<tr><td>{{ __(\App\Models\Sale::METHODS[$method->payment_method]) }}</td><td class="num">{{ $method->sales_count }}</td><td class="num">@rp($method->total)</td></tr>@empty<tr><td colspan="3"><x-empty>{{ __('Belum ada penjualan di rentang ini.') }}</x-empty></td></tr>@endforelse
            </tbody></table></div>
        </div>
    </section>
    <section class="panel grid gap-4">
        <h2 class="text-xl font-semibold">{{ __('Grafik penjualan') }}</h2>
        <x-bar-chart :points="$series" />
        <details><summary class="font-semibold">{{ __('Lihat sebagai tabel') }}</summary>
            <table class="table mt-3"><thead><tr><th>{{ __('Tanggal') }}</th><th class="num">{{ __('Transaksi') }}</th><th class="num">{{ __('Total') }}</th></tr></thead><tbody>@foreach ($series as $point)<tr><td>{{ $point['label'] }}</td><td class="num">{{ $point['count'] }}</td><td class="num">@rp($point['total'])</td></tr>@endforeach</tbody></table>
        </details>
    </section>
</x-layouts.app>
