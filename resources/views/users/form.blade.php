@php $granted = old('_token') ? old('permissions', []) : ($employee->permissions ?? []); @endphp
<x-layouts.app :title="$employee->exists ? __('Hak akses :code', ['code' => $employee->code]) : __('Buat New User')">
    <form method="post" action="{{ $employee->exists ? route('users.update', $employee) : route('users.store') }}" class="panel grid max-w-4xl gap-5">
        @csrf @if ($employee->exists) @method('put') @endif
        <div class="grid gap-5 md:grid-cols-2">
            @if ($employee->exists)
                <div><p class="text-sm font-semibold">{{ __('Akun') }}</p><p class="py-2">{{ $employee->user ? $employee->user->username.' ('.$employee->user->email.')' : __('Belum ada yang mendaftar dengan ID ini.') }}</p></div>
            @else
                <x-field :label="__('ID karyawan')" name="code" :value="$employee->code" :hint="__('Karyawan memakai ID ini saat membuat akun.')" required />
            @endif
            <x-field :label="__('Jabatan')" name="position" :value="$employee->position" />
        </div>
        <fieldset class="min-w-0 overflow-x-auto">
            <legend class="font-semibold">{{ __('Hak akses') }}</legend>
            <table class="table">
                <thead><tr><th>{{ __('Fitur') }}</th>@foreach (\App\Support\Modules::ACTIONS as $label)<th class="text-center">{{ __($label) }}</th>@endforeach</tr></thead>
                <tbody>@foreach (\App\Support\Modules::ALL as $module => $name)
                    <tr><td class="font-semibold">{{ __($name) }}</td>@foreach (\App\Support\Modules::ACTIONS as $action => $label)<td class="text-center"><input type="checkbox" class="accent-rack size-5" name="permissions[{{ $module }}][]" value="{{ $action }}" aria-label="{{ __($name) }}: {{ __($label) }}" @checked(in_array($action, $granted[$module] ?? []))></td>@endforeach</tr>
                @endforeach</tbody>
            </table>
        </fieldset>
        <p class="text-steel text-sm">{{ __('Memilih Tambah, Edit, atau Hapus otomatis memberi akses Lihat. Manajemen Pengguna dan database hanya untuk admin.') }}</p>
        <div class="flex gap-2"><button class="btn btn-main">{{ __('Simpan') }}</button><a class="btn" href="{{ route('users.index') }}">{{ __('Batal') }}</a></div>
    </form>
</x-layouts.app>
