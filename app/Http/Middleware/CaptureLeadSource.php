<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers, for this visit, where a visitor came from: the utm_ tags of an ad or newsletter link, or the site that linked here.
 * The first source of the visit wins, so an enquiry is credited to what brought the visitor in. Only tags and a host name are kept.
 */
class CaptureLeadSource
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->hasSession() && ! $request->session()->has('lead_source')) {
            $tag = fn (string $key, int $max) => is_string($v = $request->query($key)) && preg_match('/^[\w .:\/+-]{1,'.$max.'}$/u', $v) ? $v : null;
            $source = array_filter(['utm_source' => $tag('utm_source', 80), 'utm_medium' => $tag('utm_medium', 80), 'utm_campaign' => $tag('utm_campaign', 120)]);
            $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            if (is_string($referrer) && $referrer !== $request->getHost() && strlen($referrer) <= 160) {
                $source['referrer_host'] = mb_strtolower(preg_replace('/^www\./', '', $referrer));
            }
            if ($source) {
                $request->session()->put('lead_source', $source);
            }
        }

        return $next($request);
    }
}
