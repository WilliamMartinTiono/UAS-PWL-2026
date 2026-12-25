<x-layouts.app :title="__('Profil')">
    <form method="post" enctype="multipart/form-data" action="{{ route('profile.update') }}" class="panel grid max-w-3xl gap-5 md:grid-cols-2">
        @csrf @method('put')
        <div class="flex items-center gap-4 md:col-span-2"><x-avatar :user="$user" class="size-20 text-4xl" /><div><p class="font-semibold">{{ $user->username }}</p><p class="text-steel text-sm">{{ __('Username tidak bisa diubah.') }}</p></div></div>
        <x-field :label="__('Nama lengkap')" name="name" :value="$user->name" required />
        <x-field :label="__('Email')" name="email" type="email" :value="$user->email" required />
        <x-upload :label="__('Foto profil')" name="photo" :pdf="false" />
        <x-field :label="__('Password saat ini')" name="email_password" type="password" autocomplete="current-password" :hint="__('Hanya perlu diisi kalau email diganti.')" />
        <div class="md:col-span-2"><button class="btn btn-main">{{ __('Simpan profil') }}</button></div>
    </form>
    <form method="post" action="{{ route('profile.password') }}" class="panel grid max-w-3xl gap-5 md:grid-cols-2">
        @csrf @method('put')
        <h2 class="text-xl font-semibold md:col-span-2">{{ __('Ubah password') }}</h2>
        <div class="md:col-span-2"><x-field :label="__('Password lama')" name="current_password" type="password" autocomplete="current-password" required /></div>
        <x-field :label="__('Password baru')" name="password" type="password" autocomplete="new-password" :hint="__('Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.')" required />
        <x-field :label="__('Ulangi password baru')" name="password_confirmation" type="password" autocomplete="new-password" required />
        <div class="md:col-span-2"><button class="btn btn-main">{{ __('Ubah password') }}</button></div>
    </form>
</x-layouts.app>
