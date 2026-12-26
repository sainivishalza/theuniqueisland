<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Baseline browser hardening. The CSP is report-only first: it logs violations without breaking pages. */
class SecurityHeaders
{
    /** Pages that must never appear in search results: private areas, forms, utilities and the API. */
    public const NOINDEX_PATHS = ['broker/*', 'staff/*', 'deal/*', 'deal-outcome/*', 'admin*', 'host', 'host/*', 'account*', 'login', 'register', 'forgot-password', 'reset-password/*', 'auth/*', 'api/*', 'docs/*', 'compare', 'currency/*', 'locale/*', 'islands-near', 'csp-report', 'island/*/view', 'logout', 'health', 'newsletter/*', 'island/*/availability.ics', 'shortlist/*', 'two-factor', 'embed/*', 'private/*', 'list-your-island/*', 'outreach/*', 'directory/no-thanks/*', 'email-preferences', 'saved', 'units/*', 'partner', 'partner/*', 'connect/*', 'documents/*', 'admin-files/*', 'webhooks/*', 'survey', 'filament/*'];

    /** Extra views of one listing: useful to a visitor, near copies of the island page to a search engine. */
    private const LISTING_EXTRAS = ['islands.passport', 'islands.brochure', 'islands.slideshow', 'islands.story', 'islands.access'];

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
        $embeddable ? $h->remove('X-Frame-Options') : $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (self::isPrivatePath($request)) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($request->routeIs(...self::LISTING_EXTRAS)) {
            $h->set('X-Robots-Tag', 'noindex, follow');
        }

        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Alpine and the admin panel evaluate expressions at runtime and use inline scripts, so 'unsafe-inline' and 'unsafe-eval' stay.
        // What the policy does stop: scripts, frames, forms and data sent to any site not listed here.
        $policy = implode('; ', [
            "default-src 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com https://plausible.io https://www.googletagmanager.com https://www.clarity.ms https://*.clarity.ms",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "img-src 'self' data: blob: https: https://*.tile.openstreetmap.org https://server.arcgisonline.com",
            "font-src 'self' data: https://fonts.bunny.net",
            "connect-src 'self' data: blob: https://plausible.io https://*.google-analytics.com https://www.gstatic.com https://overpass-api.de https://*.clarity.ms",
            "worker-src 'self' blob:",
            "media-src 'self' blob: https:",
            'frame-src https://challenges.cloudflare.com https://www.youtube-nocookie.com https://player.vimeo.com',
            $embeddable ? 'frame-ancestors *' : "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            'report-uri /csp-report',
        ]);

        // The API docs page loads its viewer from a CDN, and the local Vite dev server runs on another port: report only there.
        $reportOnly = $request->is('docs/*') || file_exists(public_path('hot'));
        $h->set($reportOnly ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy', $policy);

        return $response;
    }
}
