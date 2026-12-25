@props(['title', 'intro' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('mark.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    <div class="tag tag-cover flex flex-col justify-between gap-16 rounded-none px-6 py-6 lg:sticky lg:top-0 lg:h-screen lg:p-12">
        <p class="flex items-center gap-3 text-xl font-semibold"><img src="{{ asset('mark.svg') }}" alt="" class="size-10">{{ config('app.name') }}</p>
        <p class="hidden max-w-md text-4xl leading-tight font-semibold text-balance lg:block">{{ __('Kasir, stok, dan pembukuan toko dalam satu tempat.') }}</p>
    </div>
    <main class="grid content-center justify-items-center px-5 py-10">
        <div class="grid w-full max-w-md gap-6">
            <div class="grid gap-1.5">
                <h1 class="text-3xl font-semibold">{{ $title }}</h1>
                @if ($intro)<p class="text-steel">{{ $intro }}</p>@endif
            </div>
            @if (session('success'))<p class="text-go flex gap-2.5 rounded-lg bg-green-100/70 px-4 py-3" role="status"><x-icon name="check" class="mt-0.5" />{{ session('success') }}</p>@endif
            {{ $slot }}
            <form method="post" action="{{ route('locale') }}" class="border-line flex gap-4 border-t pt-5 text-sm">
                @csrf
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
                    <button name="locale" value="{{ $code }}" class="{{ app()->getLocale() === $code ? 'font-semibold' : 'text-steel hover:text-rack' }}">{{ $name }}</button>
                @endforeach
            </form>
        </div>
    </main>
</div>
</body>
</html>
