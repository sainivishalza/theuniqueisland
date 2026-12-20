<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** While a staff member is looking at a broker's account, nothing can be changed: only reading, and the way back. */
class LookOnlyWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('impersonator') && ! $request->isMethodSafe() && ! $request->routeIs('impersonate.stop', 'logout')) {
            abort(403, 'You are viewing this account as staff. Changes are switched off.');
        }

        return $next($request);
    }
}
