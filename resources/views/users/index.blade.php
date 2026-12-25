<x-layouts.app :title="__('Manajemen Pengguna')">
    <x-slot:actions><a class="btn btn-main" href="{{ route('users.create') }}">{{ __('Buat New User') }}</a></x-slot:actions>
    @if ($pendingCount)<p class="bg-tag/30 rounded-xl px-4 py-3">{{ __(':count akun menunggu persetujuan.', ['count' => $pendingCount]) }} <a class="underline" href="{{ route('users.index', ['status' => 'pending']) }}">{{ __('Tinjau') }}</a></p>@endif
    @php $statuses = ['empty' => __('Belum dipakai'), 'pending' => __('Menunggu'), 'active' => __('Aktif'), 'suspended' => __('Nonaktif')]; $colors = ['empty' => 'bg-slate-200 text-slate-800', 'pending' => 'bg-amber-100 text-amber-900', 'active' => 'bg-green-100 text-green-900', 'suspended' => 'bg-red-100 text-red-900']; @endphp
    <form class="panel flex flex-wrap items-end gap-3"><x-search :placeholder="__('Username, email, atau ID karyawan')" />
        <label class="grid gap-1 text-sm font-semibold">{{ __('Status') }}<select name="status" class="input font-normal"><option value="">{{ __('Semua') }}</option>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></label>
        <button class="btn btn-main">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('ID karyawan') }}</th><th>{{ __('Username') }}</th><th>{{ __('Email') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($employees as $employee)
                @php $account = $employee->user; $key = $account?->status ?? 'empty'; @endphp
                <tr><td class="font-semibold">{{ $employee->code }}</td><td>{{ $account?->username ?? '-' }}</td><td>{{ $account?->email ?? '-' }}</td><td><span class="badge {{ $colors[$key] }}">{{ $statuses[$key] }}</span></td>
                    <td class="num">
                        @if ($account?->isAdmin())<span class="text-steel">{{ __('Admin, semua akses') }}</span>
                        @else
                            @if ($key === 'pending')
                                <form method="post" class="inline" action="{{ route('users.status', $employee) }}">@csrf @method('patch')<button name="status" value="active" class="btn btn-small btn-go">{{ __('Terima') }}</button></form>
                                <x-delete :action="route('users.reject', $employee)" :confirm="__('Tolak pendaftaran :name?', ['name' => $account->username])" :label="__('Tolak')" />
                            @elseif ($key === 'active')
                                <x-delete method="patch" :action="route('users.status', [$employee, 'status' => 'suspended'])" :confirm="__('Nonaktifkan akun :name?', ['name' => $account->username])" :label="__('Nonaktifkan')" />
                            @elseif ($key === 'suspended')
                                <form method="post" class="inline" action="{{ route('users.status', $employee) }}">@csrf @method('patch')<button name="status" value="active" class="btn btn-small">{{ __('Aktifkan') }}</button></form>
                            @endif
                            <a class="btn btn-small" href="{{ route('users.edit', $employee) }}">{{ __('Hak akses') }}</a>
                            <x-delete :action="route('users.destroy', $employee)" :confirm="__('Hapus :name beserta akunnya?', ['name' => $employee->code])" />
                        @endif
                    </td></tr>
            @empty
                <tr><td colspan="5"><x-empty>{{ __('Tidak ada akun yang cocok.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $employees->links() }}
</x-layouts.app>
