<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends users flagged must_change_password to the admin profile page until they set a new password. */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password
            && ! $request->routeIs('filament.admin.auth.profile', 'filament.admin.auth.logout')
            && ! $request->is('livewire*', 'livewire-*/*')) {
            return redirect()->route('filament.admin.auth.profile')
                ->with('warning', 'Please set a new password to continue.');
        }

        return $next($request);
    }
}
