<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;

/** Route level gate. Record level checks still happen in the controller. */
class RequirePermission
{
    public function __construct(private Access $access) {}

    public function handle(Request $request, Closure $next, string $ability)
    {
        abort_unless($this->access->can($request->user(), $ability), 403);

        return $next($request);
    }
}
