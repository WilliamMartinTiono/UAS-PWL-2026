@props(['logs', 'deletable' => false])
@php $colors = ['info' => 'bg-sky-100 text-sky-900', 'warning' => 'bg-amber-100 text-amber-900', 'error' => 'bg-red-100 text-red-900', 'debug' => 'bg-slate-200 text-slate-800']; @endphp
<table class="table">
    <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Jam') }}</th><th>{{ __('Level') }}</th><th>{{ __('Pengguna') }}</th><th>{{ __('Kejadian') }}</th><th>{{ __('Device') }}</th><th>IP</th>@if ($deletable)<th></th>@endif</tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td class="whitespace-nowrap">{{ $log->created_at->translatedFormat('j M Y') }}</td>
            <td class="tabular-nums">{{ $log->created_at->format('H:i:s') }}</td>
            <td><span class="badge {{ $colors[$log->level] ?? '' }}">{{ $log->level }}</span></td>
            <td>{{ $log->user_name ?? '-' }}</td>
            <td class="min-w-56">{{ $log->description }}</td>
            <td class="whitespace-nowrap">{{ $log->device }}</td>
            <td>{{ $log->ip }}</td>
            @if ($deletable)<td class="num"><x-delete :action="route('logs.destroy', $log)" :confirm="__('Hapus log ini?')" /></td>@endif
        </tr>
    @empty
        <tr><td colspan="8"><x-empty>{{ __('Belum ada log.') }}</x-empty></td></tr>
    @endforelse
    </tbody>
</table>
