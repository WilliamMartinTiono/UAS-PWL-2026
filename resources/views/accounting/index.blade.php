<x-layouts.app :title="__('Akuntansi')">
    @if (auth()->user()->canAccess('accounting', 'create'))
        <x-slot:actions><a class="btn btn-go" href="{{ route('accounting.create', ['type' => 'in']) }}">{{ __('Kamu menerima') }}</a><a class="btn btn-stop" href="{{ route('accounting.create', ['type' => 'out']) }}">{{ __('Kamu membayar') }}</a></x-slot:actions>
    @endif
    <form class="panel flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-sm font-semibold">{{ __('Periode') }}<select name="period" class="input font-normal">@foreach (\App\Http\Controllers\AccountingController::PERIODS as $key => $label)<option value="{{ $key }}" @selected($period === $key)>{{ __($label) }}</option>@endforeach</select></label>
        <label class="grid gap-1 text-sm font-semibold">{{ __('Tanggal acuan') }}<input type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="input font-normal"></label>
        <button class="btn btn-main">{{ __('Terapkan') }}</button>
    </form>
    <section class="flex flex-wrap items-center gap-8">
        <div class="tag"><p class="text-sm">{{ __('Saldo') }}</p><p class="text-3xl font-semibold">@rp($received - $paid)</p></div>
        <div><p class="text-steel text-sm">{{ __('Total menerima') }}</p><p class="font-sign text-go text-2xl font-semibold">@rp($received)</p></div>
        <div><p class="text-steel text-sm">{{ __('Total membayar') }}</p><p class="font-sign text-stop text-2xl font-semibold">@rp($paid)</p></div>
    </section>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Catatan') }}</th><th class="num">{{ __('Menerima') }}</th><th class="num">{{ __('Membayar') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr><td class="whitespace-nowrap">{{ $entry->occurred_at->translatedFormat('j M Y H:i') }}</td><td>{{ $entry->note ?: '-' }}</td><td class="num text-go font-semibold">@if ($entry->type === 'in')@rp($entry->total)@endif</td><td class="num text-stop font-semibold">@if ($entry->type === 'out')@rp($entry->total)@endif</td><td class="num"><a class="btn btn-small" href="{{ route('accounting.show', $entry) }}">{{ __('Buka') }}</a></td></tr>
            @empty
                <tr><td colspan="5"><x-empty>{{ __('Belum ada transaksi di periode ini.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $entries->links() }}
</x-layouts.app>
