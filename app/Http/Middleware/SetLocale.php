<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale', config('app.locale'));
        app()->setLocale(in_array($locale, config('app.supported_locales'), true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
