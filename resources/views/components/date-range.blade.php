@props(['from' => request('from'), 'to' => request('to')])
<label class="grid gap-1 text-sm font-semibold">{{ __('Dari') }}<input type="date" name="from" value="{{ $from }}" class="input font-normal"></label>
<label class="grid gap-1 text-sm font-semibold">{{ __('Sampai') }}<input type="date" name="to" value="{{ $to }}" class="input font-normal"></label>
