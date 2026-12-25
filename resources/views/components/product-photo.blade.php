@props(['product'])
@if ($product->photo && ! str_ends_with($product->photo, '.pdf'))
    <img src="{{ \App\Services\UploadService::url($product->photo) }}" alt="" loading="lazy" class="border-line size-12 rounded-lg border object-cover">
@elseif ($product->photo)
    <a href="{{ \App\Services\UploadService::url($product->photo) }}" target="_blank" class="border-line grid size-12 rounded-lg place-items-center border text-xs underline">PDF</a>
@else
    <span class="bg-floor text-steel font-sign grid size-12 rounded-lg place-items-center text-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
@endif
