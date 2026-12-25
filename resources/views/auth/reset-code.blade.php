<x-layouts.guest :title="__('Masukkan kode OTP')">
    <form method="post" action="{{ route('password.verify') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('Email')" name="email" type="email" :value="session('reset_email')" autocomplete="email" required />
        <x-field :label="__('Kode OTP')" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required />
        <button class="btn btn-main">{{ __('Lanjut') }}</button>
    </form>
    <a class="text-sm underline" href="{{ route('password.request') }}">{{ __('Kirim kode baru') }}</a>
</x-layouts.guest>
