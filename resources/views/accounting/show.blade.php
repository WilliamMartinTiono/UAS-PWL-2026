<x-layouts.app :title="__(\App\Models\CashEntry::TYPES[$entry->type])">
    <x-slot:actions>
        <a class="btn" href="{{ route('accounting.index') }}">{{ __('Kembali ke daftar') }}</a>
        @if (auth()->user()->canAccess('accounting', 'update'))<a class="btn" href="{{ route('accounting.edit', $entry) }}">{{ __('Edit transaksi') }}</a>@endif
        @if (! $entry->isAutomatic() && auth()->user()->canAccess('accounting', 'delete'))<x-delete :action="route('accounting.destroy', $entry)" :confirm="__('Hapus transaksi ini?')" :label="__('Hapus transaksi')" class="min-h-10" />@endif
    </x-slot:actions>
    <section class="panel grid max-w-3xl gap-5 md:grid-cols-2">
        <dl class="grid content-start gap-3">
            <div><dt class="text-steel text-sm">{{ __('Tanggal') }}</dt><dd>{{ $entry->occurred_at->translatedFormat('l, j F Y H:i') }}</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Nominal') }}</dt><dd>@rp($entry->amount)</dd></div>
            <div><dt class="text-steel text-sm">PPN</dt><dd>{{ $entry->ppn ? \App\Support\Rupiah::format($entry->tax) : __('Tidak aktif') }}</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Total') }}</dt><dd class="font-sign text-2xl font-semibold">@rp($entry->total)</dd></div>
            <div><dt class="text-steel text-sm">{{ __('Catatan') }}</dt><dd class="whitespace-pre-line">{{ $entry->note ?: '-' }}</dd></div>
            @if ($entry->sale_id && auth()->user()->canAccess('sales'))<a class="underline" href="{{ route('sales.show', $entry->sale_id) }}">{{ __('Lihat struk') }}</a>@endif
            @if ($entry->purchase_id && auth()->user()->canAccess('purchases'))<a class="underline" href="{{ route('purchases.show', $entry->purchase_id) }}">{{ __('Lihat pembelian') }}</a>@endif
        </dl>
        <div>
            <h2 class="mb-2 text-lg font-semibold">{{ __('Bukti pembayaran') }}</h2>
            @if (! $entry->proof)<p class="text-steel">{{ __('Belum ada bukti.') }}</p>
            @elseif (str_ends_with($entry->proof, '.pdf'))<a class="btn" target="_blank" href="{{ \App\Services\UploadService::url($entry->proof) }}">{{ __('Lihat PDF') }}</a>
            @else<a target="_blank" href="{{ \App\Services\UploadService::url($entry->proof) }}"><img class="border-line border" src="{{ \App\Services\UploadService::url($entry->proof) }}" alt="{{ __('Bukti pembayaran') }}"></a>@endif
        </div>
    </section>
</x-layouts.app>
