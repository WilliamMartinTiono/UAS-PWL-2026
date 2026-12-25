<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['id' => 'Indonesia', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale') ?? Setting::read('locale');

        App::setLocale(array_key_exists((string) $locale, self::LOCALES) ? $locale : 'id');

        return $next($request);
    }
}
