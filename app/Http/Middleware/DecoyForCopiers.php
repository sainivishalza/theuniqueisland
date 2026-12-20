<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Website copying tools get a page with nothing on it worth copying. This only slows the lazy: a tool can lie about its name.
 * It never changes what a person or a search engine sees, and never invents facts about a listing.
 */
class DecoyForCopiers
{
    /** Names that website downloaders announce themselves with. */
    private const COPIERS = '/httrack|webcopier|webzip|teleport ?pro|offline explorer|sitesnagger|webreaper|webstripper|cyotek|wget/i';

    /** A link no person sees and robots.txt forbids. Whoever follows it is a program ignoring the rules. */
    public const TRAP = 'members-archive';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('health', 'robots.txt', 'api/*') || $request->user()) {
            return $next($request);
        }

        $visitor = 'copier:'.sha1($request->ip().'|'.$request->userAgent());
        if ($request->is(self::TRAP)) {
            Cache::put($visitor, true, now()->addHour());
        }

        if (Cache::has($visitor) || preg_match(self::COPIERS, (string) $request->userAgent())) {
            return response('<!doctype html><title>Not available</title><p>This content is protected and may not be copied. Visit theuniqueisland.com in a web browser.</p>', 200,
                ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
        }

        return $next($request);
    }
}
