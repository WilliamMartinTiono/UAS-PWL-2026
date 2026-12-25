<x-layouts.guest :title="__('Lupa password')" :intro="__('Masukkan email akunmu. Kami kirim kode OTP untuk membuat password baru.')">
    <form method="post" action="{{ route('password.send') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('Email')" name="email" type="email" autocomplete="email" required autofocus />
        <button class="btn btn-main">{{ __('Kirim kode') }}</button>
    </form>
    <a class="text-sm underline" href="{{ route('login') }}">{{ __('Kembali ke login') }}</a>
</x-layouts.guest>
