<x-layouts.guest :title="__('Buat akun')" :intro="__('Minta ID karyawan ke admin dulu. Akun bisa dipakai setelah admin menyetujuinya.')">
    <form method="post" action="{{ route('register') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('ID karyawan')" name="employee_code" required />
        <x-field :label="__('Nama lengkap')" name="name" autocomplete="name" required />
        <x-field :label="__('Username')" name="username" autocomplete="username" :hint="__('Username tidak bisa diubah setelah akun dibuat.')" required />
        <x-field :label="__('Email')" name="email" type="email" autocomplete="email" required />
        <x-field :label="__('Password')" name="password" type="password" autocomplete="new-password" :hint="__('Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.')" required />
        <x-field :label="__('Ulangi password')" name="password_confirmation" type="password" autocomplete="new-password" required />
        <button class="btn btn-main">{{ __('Kirim pendaftaran') }}</button>
    </form>
    <a class="text-sm underline" href="{{ route('login') }}">{{ __('Kembali ke login') }}</a>
</x-layouts.guest>
