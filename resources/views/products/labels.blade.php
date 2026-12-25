<x-layouts.app :title="$type === 'qr' ? __('Cetak QR') : __('Cetak barcode')">
    <x-slot:actions><button class="btn btn-main" data-print>{{ __('Cetak') }}</button></x-slot:actions>
    <div class="flex flex-wrap gap-2 rounded-2xl bg-white p-4 print:p-0">
        @foreach ($labels as $label)
            @for ($i = 0; $i < $copies; $i++)
                <div class="border-line grid w-52 break-inside-avoid justify-items-center gap-1 border p-2 text-center text-xs">
                    <strong class="line-clamp-2">{{ $label['product']->name }}</strong>
                    <div class="{{ $type === 'qr' ? 'w-28' : 'h-14 w-full [&>svg]:h-full [&>svg]:w-full' }}">{!! $label['svg'] !!}</div>
                    <span>{{ $label['product']->barcode }}</span>
                    <strong class="font-sign text-base">@rp($label['product']->sell_price)</strong>
                </div>
            @endfor
        @endforeach
    </div>
</x-layouts.app>
