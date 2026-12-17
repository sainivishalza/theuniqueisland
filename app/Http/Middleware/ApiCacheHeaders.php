<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Public GET responses get a short shared cache and an ETag; anything authenticated is never cached. */
class ApiCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return $response;
        }

        if ($request->bearerToken() || $request->user()) {
            return $response->setPrivate()->header('Cache-Control', 'private, no-store');
        }

        $etag = '"'.md5($response->getContent()).'"';
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'public, max-age=60');

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304)->withHeaders(['ETag' => $etag, 'Cache-Control' => 'public, max-age=60']);
        }

        return $response;
    }
}
