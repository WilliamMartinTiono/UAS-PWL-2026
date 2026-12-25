@props(['title'])
@php
    $user = auth()->user();
    $groups = [
        '' => [['dashboard', __('Beranda'), true, 'beranda', 'home']],
        __('Operasional') => [
            ['pos.index', __('Point of Sale'), $user->canAccess('pos'), 'kasir*', 'pos'],
            ['products.index', __('Manajemen Gudang'), $user->canAccess('products'), 'gudang*', 'box'],
            ['purchases.index', __('Pembelian'), $user->canAccess('purchases'), 'pembelian*', 'cart'],
            ['sales.index', __('Riwayat Transaksi'), $user->canAccess('sales'), 'transaksi*', 'receipt'],
        ],
        __('Keuangan') => [
            ['accounting.index', __('Akuntansi'), $user->canAccess('accounting'), 'akuntansi*', 'wallet'],
            ['reports.index', __('Laporan Keuangan'), $user->canAccess('reports'), 'laporan*', 'chart'],
        ],
        __('Administrasi') => [
            ['master.suppliers.index', __('Master Data'), $user->canAccess('master'), 'master*', 'layers'],
            ['users.index', __('Manajemen Pengguna'), $user->isAdmin(), 'pengguna*', 'users'],
            ['logs.index', __('Log Events'), $user->canAccess('logs'), 'log*', 'clock'],
            ['settings.edit', __('Pengaturan'), $user->canAccess('settings'), 'pengaturan*', 'settings'],
        ],
    ];
    $groups = array_filter(array_map(fn (array $links): array => array_filter($links, fn (array $link): bool => $link[2]), $groups));
    $reopen = $errors->any() && old('_dialog') ? ['dialog' => old('_dialog'), 'action' => old('_action'), 'values' => old()] : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('mark.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @if($reopen) data-reopen="{{ json_encode($reopen) }}" @endif>
<div class="lg:grid lg:min-h-screen lg:grid-cols-[16rem_minmax(0,1fr)] print:block">
    <aside class="bg-rack-deep text-white lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <div class="flex items-center justify-between gap-3 px-5 py-4 lg:pt-6">
            <a href="{{ route('dashboard') }}" class="font-sign flex items-center gap-3 text-lg font-semibold tracking-tight"><img src="{{ asset('mark.svg') }}" alt="" class="size-9">{{ config('app.name') }}</a>
            <button type="button" class="flex items-center gap-2 rounded-lg border border-white/25 px-3 py-1.5 text-sm lg:hidden" data-toggle="main-nav" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu" />{{ __('Menu') }}</button>
        </div>
        <nav id="main-nav" class="hidden px-3 pb-6 lg:block" aria-label="{{ __('Menu') }}">
            @foreach ($groups as $heading => $links)
                @if ($heading)<p class="px-3 pt-5 pb-1.5 text-sm text-white/55">{{ $heading }}</p>@endif
                <div class="grid gap-0.5">
                    @foreach ($links as [$route, $label, $visible, $pattern, $icon])
                        <a href="{{ route($route) }}" class="nav-link" @if (request()->is($pattern)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>
    <div class="min-w-0">
        <header class="border-line/80 flex flex-wrap items-center justify-between gap-3 border-b bg-white/85 px-5 py-3 backdrop-blur lg:sticky lg:top-0 lg:z-20 lg:px-8">
            <p class="text-steel text-sm tabular-nums"><time data-clock data-locale="{{ app()->getLocale() }}">{{ now()->translatedFormat('l, j F Y H:i') }}</time></p>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('profile.edit') }}" class="hover:bg-floor flex items-center gap-2.5 rounded-lg py-1 pr-3 pl-1 font-semibold transition-colors">
                    <x-avatar :user="$user" class="size-8 text-sm" />{{ $user->name }}
                </a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-small">{{ __('Keluar') }}</button></form>
            </div>
        </header>
        <main class="grid grid-cols-[minmax(0,1fr)] mx-auto w-full max-w-[100rem] gap-5 px-5 py-6 lg:px-8 lg:py-8">
            <div class="no-print flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-3xl font-semibold">{{ $title }}</h1>
                @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
            </div>
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
<dialog id="confirm" aria-labelledby="confirm-message" class="max-w-md">
    <div class="grid gap-6 p-6">
        <p id="confirm-message" class="font-sign text-lg font-semibold tracking-tight"></p>
        <div class="flex justify-end gap-2"><button type="button" class="btn" data-close autofocus>{{ __('Tidak jadi') }}</button><button type="button" class="btn btn-stop" data-confirm-yes></button></div>
    </div>
</dialog>
</body>
</html>
