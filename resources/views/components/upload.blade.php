@props(['label', 'name', 'current' => null, 'pdf' => true])
@php $id = 'u-'.$name; @endphp
<div class="grid content-start gap-2" data-upload>
    <label for="{{ $id }}" class="text-sm font-semibold">{{ $label }}</label>
    <div class="flex flex-wrap gap-2">
        <input id="{{ $id }}" name="{{ $name }}" type="file" accept="image/png,image/jpeg{{ $pdf ? ',application/pdf' : '' }}" class="input min-w-0 flex-1">
        <button type="button" class="btn" data-camera>{{ __('Ambil foto') }}</button>
    </div>
    <p class="text-steel text-sm">{{ $pdf ? __('PNG, JPG, atau PDF, maksimal 5 MB.') : __('PNG atau JPG, maksimal 5 MB.') }}</p>
    <img data-preview class="border-line hidden max-h-40 rounded-lg border object-contain" alt="{{ __('Pratinjau') }}">
    @if ($current)<a href="{{ \App\Services\UploadService::url($current) }}" target="_blank" class="text-sm underline">{{ __('Lihat file saat ini') }}</a>@endif
    @error($name)<p class="text-stop text-sm">{{ $message }}</p>@enderror
    <dialog data-camera-dialog>
        <div class="grid gap-3 p-4">
            <video playsinline muted class="bg-rack w-full rounded-lg"></video>
            <p class="text-stop hidden" data-camera-error>{{ __('Kamera tidak bisa dibuka. Izinkan akses kamera di browser, atau pilih file.') }}</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn" data-camera-close>{{ __('Batal') }}</button>
                <button type="button" class="btn btn-main" data-camera-shot>{{ __('Pakai foto ini') }}</button>
            </div>
        </div>
    </dialog>
</div>
