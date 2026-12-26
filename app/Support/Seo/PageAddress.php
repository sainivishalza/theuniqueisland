<?php

namespace App\Support\Seo;

use Illuminate\Http\Request;

/** One page's address in each language, as search engines should see it. */
class PageAddress
{
    /** The only query value that makes a different page worth listing (it is in the sitemap). */
    private const KEPT = ['country'];

    /** The page without a language: what canonical and x-default point to. */
    public static function base(Request $request): string
    {
        $kept = array_filter($request->only(self::KEPT), fn ($v) => is_string($v) && preg_match('/^[A-Z]{2}$/', $v));

        return $request->url().($kept ? '?'.http_build_query($kept) : '');
    }

    /** The same address in one language. English is the plain address. */
    public static function in(string $address, ?string $locale): string
    {
        return $locale === null || $locale === 'en' ? $address : $address.(str_contains($address, '?') ? '&' : '?').'lang='.$locale;
    }

    /** Search engines know Filipino by the two-letter code of Tagalog. */
    public static function hreflang(string $locale): string
    {
        return $locale === 'fil' ? 'tl' : $locale;
    }
}
