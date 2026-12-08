<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureFacilityAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isFacilityAdmin(), 403);

        return $next($request);
    }
}
