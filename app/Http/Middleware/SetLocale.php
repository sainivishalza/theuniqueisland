<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the language of the page: the visitor's own choice (the switcher, or their profile) wins; otherwise the first language their browser
 * asks for that we offer; otherwise the site default. The page cache is keyed by the chosen language, so nobody is served another language's copy.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales');
        // ?lang=es is the language's own address, so it can be linked and indexed. It applies to that page only.
        $locale = $request->query('lang') ?? session('locale');

        if (! in_array($locale, $supported, true)) {
            $locale = $this->fromBrowser($request, $supported) ?? config('app.default_locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }

    /** @param array<int, string> $supported */
    private function fromBrowser(Request $request, array $supported): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr(str_replace('_', '-', $language), 0, 2));
            $code = $code === 'tl' ? 'fil' : $code; // browsers may say Tagalog for Filipino

            if (in_array($code, $supported, true)) {
                return $code;
            }
        }

        return null;
    }
}
