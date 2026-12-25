@props(['placeholder' => null])
<label class="grid min-w-48 flex-1 gap-1 text-sm font-semibold">{{ __('Cari') }}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input font-normal"></label>
