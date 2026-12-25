<x-layouts.app :title="__('Log Events')">
    <form class="panel flex flex-wrap items-end gap-3">
        <x-search :placeholder="__('Pengguna, kejadian, atau device')" />
        <label class="grid gap-1 text-sm font-semibold">{{ __('Level') }}
            <select name="level" class="input font-normal"><option value="">{{ __('Semua') }}</option>@foreach (\App\Models\EventLog::LEVELS as $level)<option @selected(request('level') === $level)>{{ $level }}</option>@endforeach</select></label>
        <x-date-range />
        <button class="btn btn-main">{{ __('Cari') }}</button>
    </form>
    <section class="panel overflow-x-auto">
        <x-log-table :logs="$logs" :deletable="auth()->user()->canAccess('logs', 'delete')" />
    </section>
    {{ $logs->links() }}
    @if (auth()->user()->canAccess('logs', 'delete') && $logs->total() > 0)
        <div><x-delete :action="route('logs.clear', request()->only('q', 'level', 'from', 'to'))" :confirm="__('Hapus :count log yang cocok dengan filter ini? Log tidak bisa dikembalikan.', ['count' => $logs->total()])" :label="__('Hapus :count log yang tampil di filter ini', ['count' => $logs->total()])" /></div>
    @endif
</x-layouts.app>
