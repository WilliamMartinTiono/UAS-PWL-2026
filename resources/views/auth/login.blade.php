<x-layouts.guest :title="__('Login')">
    @if (session('locked_seconds'))
        <p class="text-stop rounded-lg bg-red-100/70 px-4 py-3">{{ __('Coba lagi dalam') }} <strong class="tabular-nums" data-countdown="{{ session('locked_seconds') }}"></strong></p>
    @endif
    <form method="post" action="{{ route('login') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('Username atau email')" name="login" autocomplete="username" required autofocus />
        <x-field :label="__('Password')" name="password" type="password" autocomplete="current-password" required />
        <button class="btn btn-main min-h-11">{{ __('Login') }}</button>
    </form>
    <div class="flex justify-between text-sm">
        <a class="underline" href="{{ route('password.request') }}">{{ __('Lupa password?') }}</a>
        <a class="underline" href="{{ route('register') }}">{{ __('Buat akun') }}</a>
    </div>
</x-layouts.guest>
