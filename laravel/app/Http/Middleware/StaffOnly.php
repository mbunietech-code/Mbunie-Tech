<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Wraps every internal route. Anyone who is not staff stops here, whatever the
 * route behind it checks.
 */
class StaffOnly
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->isStaff()) {
            return $next($request);
        }

        // After sign-in or an old bookmark, send a client to their own home.
        if ($request->isMethod('get') && $request->routeIs('dashboard')) {
            return redirect()->route('portal.home');
        }

        abort(403);
    }
}
