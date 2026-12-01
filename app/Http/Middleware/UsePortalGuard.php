<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UsePortalGuard
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        if (Auth::guard($guard)->check()) {
            Auth::shouldUse($guard);
            $request->setUserResolver(fn () => Auth::guard($guard)->user());

            return $next($request);
        }

        // Preserve default 'web' guard compatibility (e.g., actingAs() in tests).
        if (Auth::guard('web')->check()) {
            Auth::shouldUse('web');

            return $next($request);
        }

        return redirect()->route('login');
    }
}
