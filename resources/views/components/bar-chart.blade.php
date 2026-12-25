@props(['points'])
@php
    [$width, $height, $left, $bottom, $top] = [960, 300, 70, 28, 12];
    $max = max(1, $points->max('total'));
    $magnitude = 10 ** floor(log10($max / 4));
    $step = max(1, collect([1, 2, 2.5, 5, 10])->map(fn ($n) => $n * $magnitude)->first(fn ($n) => $n * 4 >= $max));
    $plot = $height - $bottom - $top;
    $slot = ($width - $left) / max(1, $points->count());
    $bar = min(24, max(2, $slot - 2));
    $every = (int) ceil($points->count() / 8);
    $compact = fn ($n) => match (true) {
        $n >= 1e9 => rtrim(rtrim(number_format($n / 1e9, 1, ',', ''), '0'), ',').' '.__('M'),
        $n >= 1e6 => rtrim(rtrim(number_format($n / 1e6, 1, ',', ''), '0'), ',').' '.__('jt'),
        $n >= 1e4 => rtrim(rtrim(number_format($n / 1e3, 1, ',', ''), '0'), ',').' '.__('rb'),
        default => number_format($n, 0, ',', '.'),
    };
@endphp
<div class="relative overflow-x-auto" data-chart>
    <svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-full min-w-2xl" role="group" aria-label="{{ __('Grafik penjualan') }}">
        @for ($i = 0; $i <= 4; $i++)
            @php $y = $height - $bottom - $plot * $i / 4; @endphp
            <line x1="{{ $left }}" x2="{{ $width }}" y1="{{ $y }}" y2="{{ $y }}" class="stroke-line" />
            <text x="{{ $left - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-steel text-xs tabular-nums">{{ $compact($step * $i) }}</text>
        @endfor
        @foreach ($points->values() as $i => $point)
            @php
                $h = $plot * $point['total'] / ($step * 4);
                $x = $left + $slot * $i + ($slot - $bar) / 2;
                $base = $height - $bottom;
                $r = min(4, $bar / 2, $h);
            @endphp
            <g tabindex="0" role="img" class="group outline-none" data-tip-value="{{ \App\Support\Rupiah::format($point['total']) }}" data-tip-label="{{ $point['label'] }}, {{ __(':count transaksi', ['count' => $point['count']]) }}" aria-label="{{ $point['label'] }}: {{ \App\Support\Rupiah::format($point['total']) }}">
                <rect x="{{ $left + $slot * $i }}" y="{{ $top }}" width="{{ $slot }}" height="{{ $plot }}" fill="transparent" />
                @if ($h > 0)<path class="fill-series group-hover:brightness-125 group-focus:brightness-125" d="M{{ $x }} {{ $base }}V{{ $base - $h + $r }}q0 -{{ $r }} {{ $r }} -{{ $r }}h{{ $bar - 2 * $r }}q{{ $r }} 0 {{ $r }} {{ $r }}V{{ $base }}z" />@endif
            </g>
            @if ($i % $every === 0)<text x="{{ $left + $slot * ($i + 0.5) }}" y="{{ $height - 8 }}" text-anchor="{{ $i === 0 && $slot < 60 ? 'start' : 'middle' }}" class="fill-steel text-xs">{{ $point['label'] }}</text>@endif
        @endforeach
    </svg>
    <div class="border-line pointer-events-none absolute top-0 left-0 shadow-panel hidden rounded-lg border bg-white px-3 py-2 text-sm whitespace-nowrap" data-tip><strong class="block"></strong><span class="text-steel"></span></div>
</div>
