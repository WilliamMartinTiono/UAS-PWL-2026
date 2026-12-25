<x-layouts.app :title="__('Master Data')">
    <x-master-tabs />
    <p class="text-steel">{{ __('Karyawan muncul di sini setelah akunnya diaktifkan admin.') }}@if (auth()->user()->isAdmin()) <a class="text-rack underline" href="{{ route('users.create') }}">{{ __('Buat ID karyawan baru') }}</a>@endif</p>
    <form class="flex items-end gap-3"><x-search :placeholder="__('Nama')" /><button class="btn">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('ID karyawan') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Jabatan') }}</th><th>{{ __('Tanggal masuk') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($employees as $employee)
                <tr><td>{{ $employee->code }}</td><td class="font-semibold">{{ $employee->user->name }}</td><td>{{ $employee->position ?? '-' }}</td><td>{{ $employee->hired_at?->translatedFormat('j M Y') ?? '-' }}</td>
                    <td class="num">@if (auth()->user()->canAccess('master', 'update'))<button class="btn btn-small" data-open="edit" data-action="{{ route('master.employees.update', $employee) }}" data-values="{{ json_encode(['position' => $employee->position, 'hired_at' => $employee->hired_at?->format('Y-m-d')]) }}">{{ __('Edit') }}</button>@endif</td></tr>
            @empty
                <tr><td colspan="5"><x-empty>{{ __('Belum ada karyawan aktif.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $employees->links() }}
    <x-modal id="edit" :title="__('Edit karyawan')" method="put">
        <x-field :label="__('Jabatan')" name="position" required />
        <x-field :label="__('Tanggal masuk')" name="hired_at" type="date" required />
    </x-modal>
</x-layouts.app>
