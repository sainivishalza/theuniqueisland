<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Baseline browser hardening. The CSP is report-only first: it logs violations without breaking pages. */
class SecurityHeaders
{
    /** Pages that must never appear in search results: private areas, forms, utilities and the API. */
    public const NOINDEX_PATHS = ['admin*', 'host', 'host/*', 'account*', 'login', 'register', 'forgot-password', 'reset-password/*', 'auth/*', 'api/*', 'docs/*', 'compare', 'currency/*', 'locale/*', 'islands-near', 'csp-report', 'island/*/view', 'logout', 'health', 'newsletter/*', 'island/*/availability.ics', 'shortlist/*', 'two-factor', 'embed/*'];

    public static function isPrivatePath(Request $request): bool
    {
        // The public "become a host" landing page is the one /host/... page that should be found.
        return ! $request->is('host/become') && $request->is(...self::NOINDEX_PATHS);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        // The embed card is meant to be shown inside other people's websites; everything else may only be framed by this site.
        $embeddable = $request->is('embed/*');
        $h->remove('X-Powered-By');
        headers_sent() || header_remove('X-Powered-By');
        // The parts of the content policy that cannot break a page are enforced; the rest is still report-only below.
        $h->set('Content-Security-Policy', "object-src 'none'; base-uri 'self'; frame-ancestors ".($embeddable ? '*' : "'self'"));
        $embeddable ? $h->remove('X-Frame-Options') : $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (self::isPrivatePath($request)) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Alpine evaluates expressions at runtime, so script-src needs 'unsafe-eval' until the CSP build is adopted.
        $h->set('Content-Security-Policy-Report-Only', implode('; ', [
            "default-src 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com https://plausible.io",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://server.arcgisonline.com",
            "font-src 'self' data:",
            "connect-src 'self' https://plausible.io",
            "media-src 'self' https:",
            'frame-src https://challenges.cloudflare.com https://www.youtube-nocookie.com https://player.vimeo.com',
            $embeddable ? 'frame-ancestors *' : "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            'report-uri /csp-report',
        ]));

        return $response;
    }
}
