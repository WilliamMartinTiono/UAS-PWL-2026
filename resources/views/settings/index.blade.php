<x-layouts.app :title="__('Pengaturan')">
    <x-slot:actions><a class="btn" href="{{ route('profile.edit') }}">{{ __('Edit profil dan password') }}</a></x-slot:actions>
    <form method="post" enctype="multipart/form-data" action="{{ route('settings.update') }}" class="panel grid max-w-4xl gap-5 md:grid-cols-2">
        @csrf @method('put')
        <h2 class="text-xl font-semibold md:col-span-2">{{ __('Branding nota') }}</h2>
        <x-field :label="__('Nama perusahaan')" name="company_name" :value="$settings['company_name']" required />
        <x-field :label="__('Nomor telepon')" name="company_phone" type="tel" :value="$settings['company_phone']" />
        <x-field :label="__('Alamat perusahaan')" name="company_address" type="textarea" :value="$settings['company_address']" />
        <x-upload :label="__('Logo perusahaan')" name="company_logo" :current="$settings['company_logo']" :pdf="false" />
        <h2 class="text-xl font-semibold md:col-span-2">{{ __('Aplikasi') }}</h2>
        <x-field :label="__('Tarif PPN (%)')" name="tax_rate" type="number" step="0.01" min="0" max="100" :value="$settings['tax_rate']" required />
        <label class="flex items-center gap-2 self-end pb-2 font-semibold"><input type="checkbox" role="switch" name="pos_tax_enabled" value="1" class="accent-rack size-5" @checked($settings['pos_tax_enabled'] === '1')> {{ __('Pakai pajak di kasir') }}</label>
        <x-field :label="__('Bahasa bawaan')" name="locale" type="select" :hint="__('Dipakai di halaman login dan akun yang belum memilih bahasa.')">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)<option value="{{ $code }}" @selected($settings['locale'] === $code)>{{ $name }}</option>@endforeach</x-field>
        <x-field :label="__('Kertas printer Bluetooth')" name="printer_width" type="select"><option value="32" @selected($settings['printer_width'] === '32')>58 mm</option><option value="48" @selected($settings['printer_width'] === '48')>80 mm</option></x-field>
        @if (auth()->user()->canAccess('settings', 'update'))<div class="md:col-span-2"><button class="btn btn-main">{{ __('Simpan pengaturan') }}</button></div>@endif
    </form>
    <section class="panel grid max-w-4xl gap-3">
        <h2 class="text-xl font-semibold">{{ __('Bahasa untuk akun saya') }}</h2>
        <form method="post" action="{{ route('locale') }}" class="flex gap-2">@csrf @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)<button name="locale" value="{{ $code }}" class="btn {{ app()->getLocale() === $code ? 'btn-main' : '' }}">{{ $name }}</button>@endforeach</form>
    </section>
    <section class="panel grid max-w-4xl gap-3">
        <h2 class="text-xl font-semibold">{{ __('Printer Bluetooth') }}</h2>
        <p>{{ __('Tes koneksi dari Chrome atau Edge. Printer harus mendukung Bluetooth LE.') }}</p>
        <div><button type="button" class="btn" data-bluetooth data-unsupported="{{ __('Browser ini tidak mendukung printer Bluetooth. Pakai Chrome atau Edge.') }}" data-failed="{{ __('Gagal mencetak ke printer Bluetooth. Pastikan printer menyala dan mendukung Bluetooth LE.') }}">{{ __('Cetak tes') }}</button></div>
        <textarea hidden data-receipt-text>{{ $settings['company_name'] }} - {{ __('Tes printer berhasil') }}</textarea>
        <p class="hidden" role="status" data-receipt-message></p>
    </section>
    @if (auth()->user()->isAdmin())
        <section class="panel grid max-w-4xl gap-4">
            <h2 class="text-xl font-semibold">{{ __('Database') }}</h2>
            <p>{{ __('Ekspor menyimpan semua data ke satu file .sql. File foto tidak ikut, salin folder storage/app/private/uploads untuk mencadangkannya.') }}</p>
            <div class="flex gap-2"><a class="btn" href="{{ route('backup.export') }}">{{ __('Ekspor database') }}</a><button class="btn text-stop" data-open="restore">{{ __('Impor database') }}</button></div>
        </section>
        <x-modal id="restore" :title="__('Impor database')" :action="route('backup.import')" :submit="__('Ganti semua data')">
            <p class="text-stop">{{ __('Semua data sekarang akan diganti dengan isi file. Ekspor dulu kalau data sekarang masih dibutuhkan.') }}</p>
            <input type="file" name="file" accept=".sql" class="input" aria-label="{{ __('File cadangan') }}" required>
            <x-field :label="__('Password kamu')" name="current_password" type="password" autocomplete="current-password" required />
        </x-modal>
    @endif
</x-layouts.app>
