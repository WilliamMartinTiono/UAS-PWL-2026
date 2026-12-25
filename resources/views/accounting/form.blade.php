@php $type = old('type', $entry->type); @endphp
<x-layouts.app :title="$entry->exists ? __('Edit transaksi') : __(\App\Models\CashEntry::TYPES[$type])">
    <form method="post" enctype="multipart/form-data" action="{{ $entry->exists ? route('accounting.update', $entry) : route('accounting.store') }}" class="panel grid max-w-3xl gap-5 md:grid-cols-2">
        @csrf @if ($entry->exists) @method('put') @endif
        @if ($entry->isAutomatic())
            <p class="md:col-span-2">{{ __('Transaksi ini dibuat otomatis dari penjualan atau pembelian. Hanya catatan dan bukti yang bisa diubah.') }}</p>
        @else
            <input type="hidden" name="type" value="{{ $type }}">
            <x-field :label="__('Tanggal')" name="date" type="date" :value="$entry->occurred_at->format('Y-m-d')" required />
            <x-field :label="__('Jam')" name="time" type="time" :value="$entry->occurred_at->format('H:i')" required />
            <x-field :label="__('Nominal')" name="amount" type="number" min="1" :value="$entry->amount" required autofocus />
            <label class="flex items-center gap-2 self-end pb-2 font-semibold"><input type="checkbox" role="switch" name="ppn" value="1" class="accent-rack size-5" @checked(old('_token') ? old('ppn') : $entry->ppn)> {{ __('Tambahkan PPN :rate%', ['rate' => $taxRate]) }}</label>
        @endif
        <x-field :label="__('Catatan')" name="note" type="textarea" :value="$entry->note" />
        <x-upload :label="__('Bukti pembayaran')" name="proof" :current="$entry->proof" />
        <div class="flex flex-wrap gap-2 md:col-span-2">
            <button class="btn btn-main" name="action" value="exit">{{ __('Simpan dan keluar') }}</button>
            @unless ($entry->exists)<button class="btn" name="action" value="continue">{{ __('Simpan dan lanjutkan') }}</button>@endunless
            <a class="btn" href="{{ route('accounting.index') }}">{{ __('Batal') }}</a>
        </div>
    </form>
</x-layouts.app>
