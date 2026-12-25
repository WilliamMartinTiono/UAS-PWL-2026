<x-layouts.guest :title="$isNew ? __('Buat PIN') : __('Masukkan PIN')" :intro="$isNew ? __('Buat PIN 6 angka. PIN ini diminta setiap kali kamu login.') : __('Masukkan PIN 6 angka milikmu.')">
    <form method="post" action="{{ route('pin.store') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('PIN')" name="pin" type="password" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="off" required autofocus />
        @if ($isNew)
            <x-field :label="__('Ulangi PIN')" name="pin_confirmation" type="password" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="off" required />
        @endif
        <button class="btn btn-main">{{ $isNew ? __('Simpan PIN') : __('Lanjut') }}</button>
    </form>
    @unless ($isNew)<p class="text-steel text-sm">{{ __('Lupa PIN? Keluar, lalu pakai Lupa password untuk membuat yang baru.') }}</p>@endunless
    <form method="post" action="{{ route('logout') }}">@csrf<button class="text-sm underline">{{ __('Keluar') }}</button></form>
</x-layouts.guest>
