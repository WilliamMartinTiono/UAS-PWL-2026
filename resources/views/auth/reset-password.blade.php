<x-layouts.guest :title="__('Buat password baru')">
    <form method="post" action="{{ route('password.update') }}" class="grid gap-4">
        @csrf @method('put')
        <x-field :label="__('Password baru')" name="password" type="password" autocomplete="new-password" :hint="__('Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.')" required autofocus />
        <x-field :label="__('Ulangi password baru')" name="password_confirmation" type="password" autocomplete="new-password" required />
        <button class="btn btn-main">{{ __('Simpan password') }}</button>
    </form>
</x-layouts.guest>
