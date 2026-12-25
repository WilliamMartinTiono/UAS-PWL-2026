<x-layouts.guest :title="__('Verifikasi login admin')" :intro="__('Kamu login dari IP yang belum dikenal. Masukkan kode 6 angka yang dikirim ke email admin.')">
    <form method="post" action="{{ route('admin-verification.store') }}" class="grid gap-4">
        @csrf
        <x-field :label="__('Kode')" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus />
        <button class="btn btn-main">{{ __('Verifikasi') }}</button>
    </form>
    <a class="text-sm underline" href="{{ route('login') }}">{{ __('Kembali ke login') }}</a>
</x-layouts.guest>
