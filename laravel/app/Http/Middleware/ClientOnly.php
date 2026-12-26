<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ClientOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->isClient(), 403);

        return $next($request);
    }
}
