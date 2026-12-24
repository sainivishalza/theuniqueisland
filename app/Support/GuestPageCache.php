<?php

namespace App\Support;

use Illuminate\Http\Request;
use Spatie\ResponseCache\CacheProfiles\CacheAllSuccessfulGetRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Caches public pages for anonymous visitors only.
 * Never cached: signed-in users, pages showing a flash message or validation errors, partial (infinite scroll) fragments,
 * and anything outside the public site. The key varies by display currency and language because prices differ.
 */
class GuestPageCache extends CacheAllSuccessfulGetRequests
{
    private const SKIP = ['admin*', 'api/*', 'docs/*', 'livewire*', 'host*', 'account*', 'login', 'register', 'forgot-password', 'reset-password/*', 'auth/*', 'currency/*', 'units/*', 'locale/*', 'islands-near', 'csp-report', 'health', 'newsletter*', 'directory/no-thanks/*'];

    /** Controls both reading and writing the cache: signed-in users and flash pages must never be served a cached copy. */
    public function enabled(Request $request): bool
    {
        return parent::enabled($request) && $this->shouldCacheRequest($request);
    }

    public function shouldCacheRequest(Request $request): bool
    {
        if (! parent::shouldCacheRequest($request) || auth()->check() || $request->is(...self::SKIP)) {
            return false;
        }

        if ($request->header('HX-Request') || $request->boolean('partial')) {
            return false;
        }

        $session = $request->hasSession() ? $request->session() : null;

        // A visitor who opened a private link sees listings others must not, so nothing of theirs is kept or served from the cache.
        if ($session?->has('unlocked_islands')) {
            return false;
        }

        return ! ($session && ($session->has('status') || $session->has('_old_input') || $session->get('errors')?->any()));
    }

    public function shouldCacheResponse(Response $response): bool
    {
        return parent::shouldCacheResponse($response) && ! $response->headers->has('Set-Cookie');
    }

    public function useCacheNameSuffix(Request $request): string
    {
        return implode('|', [Currency::current(), Area::current(), app()->getLocale()]);
    }
}
