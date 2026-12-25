@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); $id = $attributes->get('id', 'f-'.$name.'-'.\Illuminate\Support\Str::random(4)); @endphp
<div class="grid content-start gap-1">
    <label for="{{ $id }}" class="text-sm font-semibold">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="3" {{ $attributes->except('id')->merge(['class' => 'input']) }}>{{ old($key, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => 'input']) }}>{{ $slot }}</select>
    @elseif ($type === 'password')
        <div class="flex">
            <input id="{{ $id }}" name="{{ $name }}" type="password" {{ $attributes->except('id')->merge(['class' => 'input rounded-r-none']) }}>
            <button type="button" class="btn rounded-l-none border-l-0" data-reveal="{{ $id }}" data-show="{{ __('Lihat') }}" data-hide="{{ __('Tutup') }}" aria-label="{{ __('Lihat atau tutup :label', ['label' => $label]) }}">{{ __('Lihat') }}</button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($key, $value) }}" {{ $attributes->except('id')->merge(['class' => 'input']) }}>
    @endif
    @if ($hint)<p class="text-steel text-sm">{{ $hint }}</p>@endif
    @error($key)<p class="text-stop text-sm">{{ $message }}</p>@enderror
</div>
